<?php

namespace Modules\Connectors\Tests\Feature;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\Token;
use Mockery;
use Modules\Connectors\Google\BlockCalendarSlot;
use Modules\Connectors\Google\CreateGmailDraft;
use Modules\Connectors\Google\WeekendMailReceived;
use Modules\Services\Models\ServiceConnection;
use Tests\TestCase;

class GoogleConnectorTest extends TestCase
{
    use RefreshDatabase;

    private int $userId;

    protected function setUp(): void
    {
        parent::setUp();

        config(['connectors.timezone' => 'Europe/Paris']);
        $this->userId = User::factory()->create()->id;
        ServiceConnection::create([
            'user_id' => $this->userId,
            'provider' => 'google',
            'access_token' => 'access-123',
            'refresh_token' => 'refresh-456',
            'expires_at' => now()->addHour(),
            'scopes' => [],
        ]);
    }

    public function test_only_mails_received_on_the_weekend_are_returned(): void
    {
        // Saturday 12 Dec 2026, 10:00 Paris / Monday 14 Dec 2026, 10:00 Paris
        $saturday = CarbonImmutable::parse('2026-12-12 10:00', 'Europe/Paris');
        $monday = CarbonImmutable::parse('2026-12-14 10:00', 'Europe/Paris');

        Http::fake([
            'gmail.googleapis.com/gmail/v1/users/me/messages?*' => Http::response([
                'messages' => [['id' => 'm-monday'], ['id' => 'm-saturday']],
            ]),
            'gmail.googleapis.com/gmail/v1/users/me/messages/m-saturday*' => Http::response(
                $this->mail('m-saturday', $saturday, 'Alice Martin <Alice@Example.com>', 'Projet urgent'),
            ),
            'gmail.googleapis.com/gmail/v1/users/me/messages/m-monday*' => Http::response(
                $this->mail('m-monday', $monday, 'bob@example.com', 'Lundi'),
            ),
        ]);

        $events = app(WeekendMailReceived::class)->check($this->userId, $saturday->subDay());

        $this->assertCount(1, $events);
        $this->assertSame('m-saturday', $events[0]['id']);
        $this->assertSame('Alice Martin', $events[0]['data']['from_name']);
        $this->assertSame('alice@example.com', $events[0]['data']['from_email']);
        $this->assertSame('Projet urgent', $events[0]['data']['subject']);
        $this->assertSame('thread-m-saturday', $events[0]['data']['thread_id']);

        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer access-123')
            && str_contains(urldecode($r->url()), 'in:inbox after:'.$saturday->subDay()->getTimestamp()));
    }

    public function test_a_draft_is_created_and_header_injection_is_blocked(): void
    {
        Http::fake(['gmail.googleapis.com/gmail/v1/users/me/drafts' => Http::response(['id' => 'draft-1'])]);

        $result = app(CreateGmailDraft::class)->run($this->userId, [
            'to' => 'alice@example.com',
            'subject' => "Re: Projet\r\nBcc: attacker@evil.com",
            'body' => 'Bien reçu, je regarde lundi.',
            'thread_id' => 'thread-1',
        ]);

        $this->assertSame(['draft_id' => 'draft-1'], $result);
        Http::assertSent(function (Request $r) {
            $raw = base64_decode(strtr($r['message']['raw'], '-_', '+/'));
            [$headers] = explode("\r\n\r\n", $raw, 2);

            return $r->method() === 'POST'
                && $r['message']['threadId'] === 'thread-1'
                && str_contains($headers, 'To: alice@example.com')
                && ! str_contains($headers, "\r\nBcc:");
        });
    }

    public function test_a_draft_needs_a_valid_recipient(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        app(CreateGmailDraft::class)->run($this->userId, ['to' => 'not-an-email', 'subject' => 'x']);
    }

    public function test_a_calendar_slot_is_blocked(): void
    {
        Http::fake(['www.googleapis.com/calendar/v3/calendars/primary/events' => Http::response([
            'id' => 'event-1', 'htmlLink' => 'https://calendar.google.com/event?eid=1',
        ])]);

        $result = app(BlockCalendarSlot::class)->run($this->userId, [
            'title' => 'Répondre à Alice',
            'start' => '2026-12-14T09:00:00+01:00',
            'duration_minutes' => 45,
        ]);

        $this->assertSame('event-1', $result['event_id']);
        Http::assertSent(fn (Request $r) => $r['summary'] === 'Répondre à Alice'
            && $r['start']['dateTime'] === '2026-12-14T09:00:00+01:00'
            && $r['end']['dateTime'] === '2026-12-14T09:45:00+01:00');
    }

    public function test_without_start_the_slot_is_on_the_next_weekday_morning(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-12 15:00', 'Europe/Paris')); // Saturday
        Http::fake(['*' => Http::response(['id' => 'event-1'])]);

        $result = app(BlockCalendarSlot::class)->run($this->userId, ['title' => 'Mails du week-end']);

        $this->assertSame('2026-12-14T09:00:00+01:00', $result['start']); // Monday
        CarbonImmutable::setTestNow();
    }

    public function test_a_rejected_token_is_renewed_once_and_the_call_retried(): void
    {
        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('refreshToken')->once()->andReturn(new Token('access-new', 'refresh-456', 3599, []));
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        Http::fake(['gmail.googleapis.com/*' => Http::sequence()
            ->push(['error' => 'invalid token'], 401)
            ->push(['id' => 'draft-1'])]);

        $result = app(CreateGmailDraft::class)->run($this->userId, ['to' => 'alice@example.com', 'subject' => 'x']);

        $this->assertSame('draft-1', $result['draft_id']);
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer access-new'));
    }

    /** @return array<string, mixed> */
    private function mail(string $id, CarbonImmutable $at, string $from, string $subject): array
    {
        return [
            'id' => $id,
            'threadId' => 'thread-'.$id,
            'internalDate' => (string) ($at->getTimestamp() * 1000),
            'snippet' => 'Bonjour, il faudrait l&#39;avancer',
            'payload' => ['headers' => [
                ['name' => 'From', 'value' => $from],
                ['name' => 'Subject', 'value' => $subject],
                ['name' => 'Message-ID', 'value' => '<'.$id.'@mail.example.com>'],
            ]],
        ];
    }
}
