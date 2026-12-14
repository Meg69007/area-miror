<?php

namespace Modules\Connectors\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Modules\Connectors\Google\BlockCalendarSlot;
use Modules\Connectors\Google\CreateGmailDraft;
use Modules\Engine\WorkflowRunner;
use Modules\Services\Models\ServiceConnection;
use Tests\TestCase;

/**
 * The engine runs the real Google REActions through the Reaction interface
 * (ADR 2), without knowing they are Google. Only Google's HTTP API is faked.
 */
class GoogleWorkflowTest extends TestCase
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

    public function test_important_sender_gets_a_draft_and_a_calendar_slot(): void
    {
        Http::fake([
            'gmail.googleapis.com/*' => Http::response(['id' => 'draft-42']),
            'www.googleapis.com/calendar/*' => Http::response(['id' => 'event-7', 'htmlLink' => 'https://cal/7']),
        ]);

        $result = $this->runner()->run($this->demoWorkflow(), $this->userId, $this->mailFrom('boss@example.com'));

        $this->assertSame('succeeded', $result['status']);
        $this->assertSame('then', $result['branch']);
        $this->assertSame(['node_1', 'node_2'], $result['done']);

        // {{ trigger.x }} reached Gmail, {{ node_1.draft_id }} reached Calendar,
        // and "45" (the engine passes text) became a 45 minutes slot.
        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/drafts')
            && $r['message']['threadId'] === 'thread-1'
            && str_contains(base64_decode(strtr($r['message']['raw'], '-_', '+/')), 'To: boss@example.com'));
        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/events')
            && $r['summary'] === 'Répondre à Budget (brouillon draft-42)'
            && $r['start']['dateTime'] === '2026-12-14T09:00:00+01:00'
            && $r['end']['dateTime'] === '2026-12-14T09:45:00+01:00');
    }

    public function test_other_senders_only_get_a_draft(): void
    {
        Http::fake(['gmail.googleapis.com/*' => Http::response(['id' => 'draft-43'])]);

        $result = $this->runner()->run($this->demoWorkflow(), $this->userId, $this->mailFrom('newsletter@shop.com'));

        $this->assertSame('succeeded', $result['status']);
        $this->assertSame('else', $result['branch']);
        $this->assertSame(['node_3'], $result['done']);
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'calendar'));
    }

    public function test_a_google_failure_stops_the_run_before_the_next_reaction(): void
    {
        Http::fake(['gmail.googleapis.com/*' => Http::response(['error' => 'backend error'], 500)]);

        $result = $this->runner()->run($this->demoWorkflow(), $this->userId, $this->mailFrom('boss@example.com'));

        $this->assertSame('failed', $result['status']);
        $this->assertStringStartsWith('node_1:', $result['error']);
        $this->assertSame([], $result['done']);
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'calendar'));
    }

    public function test_a_revoked_google_access_fails_the_run_with_a_clear_reason(): void
    {
        ServiceConnection::query()->update(['status' => ServiceConnection::STATUS_RECONNECT_REQUIRED]);
        Http::fake();

        $result = $this->runner()->run($this->demoWorkflow(), $this->userId, $this->mailFrom('boss@example.com'));

        $this->assertSame('failed', $result['status']);
        $this->assertStringContainsString('must reconnect google', $result['error']);
        Http::assertNothingSent();
    }

    private function runner(): WorkflowRunner
    {
        return new WorkflowRunner([
            'gmail.draft' => app(CreateGmailDraft::class),
            'calendar.slot' => app(BlockCalendarSlot::class),
        ]);
    }

    /** The MVP demo: weekend mail → important sender ? draft + slot : draft. */
    private function demoWorkflow(): array
    {
        $draft = [
            'type' => 'gmail.draft',
            'params' => [
                'to' => '{{ trigger.from_email }}',
                'subject' => 'Re: {{ trigger.subject }}',
                'body' => 'Bien reçu, je vous réponds lundi.',
                'thread_id' => '{{ trigger.thread_id }}',
                'in_reply_to' => '{{ trigger.message_id }}',
            ],
        ];

        return [
            'condition' => [
                'value' => '{{ trigger.from_email }}',
                'in' => 'boss@example.com, rh@example.com',
                'then' => [
                    ['id' => 'node_1', ...$draft],
                    ['id' => 'node_2', 'type' => 'calendar.slot', 'params' => [
                        'title' => 'Répondre à {{ trigger.subject }} (brouillon {{ node_1.draft_id }})',
                        'start' => '2026-12-14T09:00:00+01:00',
                        'duration_minutes' => '45',
                    ]],
                ],
                'else' => [
                    ['id' => 'node_3', ...$draft],
                ],
            ],
        ];
    }

    /** Trigger data, as WeekendMailReceived produces it. */
    private function mailFrom(string $email): array
    {
        return [
            'from_email' => $email,
            'subject' => 'Budget',
            'thread_id' => 'thread-1',
            'message_id' => '<m-1@mail.example.com>',
        ];
    }
}
