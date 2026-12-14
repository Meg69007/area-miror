<?php

namespace Modules\Services\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Modules\Services\Models\ServiceConnection;
use Tests\TestCase;

class OAuthFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-secret',
            'services.google.redirect' => 'http://api.test/api/v1/services/google/callback',
            'services.oauth.frontend_url' => 'http://front.test',
        ]);
    }

    public function test_connect_requires_an_area_login(): void
    {
        $this->getJson('/api/v1/services/google/connect')->assertUnauthorized();
    }

    public function test_unknown_service_is_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/services/myspace/connect')->assertNotFound();
    }

    public function test_connect_returns_the_google_consent_url(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $url = $this->getJson('/api/v1/services/google/connect')->assertOk()->json('url');

        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/auth', $url);
        $this->assertSame('test-client-id', $query['client_id']);
        $this->assertSame('http://api.test/api/v1/services/google/callback', $query['redirect_uri']);
        $this->assertSame('code', $query['response_type']);
        $this->assertSame('offline', $query['access_type']);
        $this->assertStringContainsString('gmail.readonly', $query['scope']);
        $this->assertStringNotContainsString('profile', $query['scope']);
        $this->assertSame(64, strlen($query['state']));
        $this->assertArrayNotHasKey('client_secret', $query);
    }

    public function test_callback_stores_the_tokens_encrypted_for_the_user_who_started(): void
    {
        $user = User::factory()->create();
        $state = $this->startConnection($user);
        $this->fakeGoogleAccount();

        $this->get('/api/v1/services/google/callback?code=abc&state='.$state)
            ->assertRedirect('http://front.test/services?service=google&status=connected');

        $connection = ServiceConnection::sole();
        $this->assertSame($user->id, $connection->user_id);
        $this->assertSame('alice@gmail.com', $connection->provider_email);
        $this->assertSame('access-123', $connection->access_token);
        $this->assertSame('refresh-456', $connection->refresh_token);
        $this->assertTrue($connection->expires_at->isFuture());

        // In the database itself, the tokens are not readable.
        $raw = DB::table('service_connections')->first();
        $this->assertStringNotContainsString('access-123', $raw->access_token);
        $this->assertStringNotContainsString('refresh-456', $raw->refresh_token);
    }

    public function test_a_reconnection_without_a_new_refresh_token_keeps_the_old_one(): void
    {
        $user = User::factory()->create();
        ServiceConnection::create([
            'user_id' => $user->id, 'provider' => 'google', 'access_token' => 'old',
            'refresh_token' => 'refresh-old', 'scopes' => [], 'status' => 'reconnect_required',
        ]);
        $state = $this->startConnection($user);
        $this->fakeGoogleAccount(refreshToken: null);

        $this->get('/api/v1/services/google/callback?code=abc&state='.$state)->assertRedirectContains('status=connected');

        $connection = ServiceConnection::sole();
        $this->assertSame('access-123', $connection->access_token);
        $this->assertSame('refresh-old', $connection->refresh_token);
        $this->assertSame('connected', $connection->status);
    }

    public function test_callback_with_an_unknown_state_is_refused(): void
    {
        Socialite::shouldReceive('driver')->never();

        $this->get('/api/v1/services/google/callback?code=abc&state=forged')
            ->assertRedirect('http://front.test/services?service=google&status=error&error=invalid_state');

        $this->assertDatabaseCount('service_connections', 0);
    }

    public function test_a_state_can_be_used_only_once(): void
    {
        $state = $this->startConnection(User::factory()->create());
        $this->fakeGoogleAccount();

        $this->get('/api/v1/services/google/callback?code=abc&state='.$state)
            ->assertRedirectContains('status=connected');
        $this->get('/api/v1/services/google/callback?code=abc&state='.$state)
            ->assertRedirectContains('error=invalid_state');
    }

    public function test_user_who_cancels_the_consent_screen_is_sent_back_with_an_error(): void
    {
        $state = $this->startConnection(User::factory()->create());

        $this->get('/api/v1/services/google/callback?error=access_denied&state='.$state)
            ->assertRedirectContains('error=access_denied');

        $this->assertDatabaseCount('service_connections', 0);
    }

    public function test_connections_are_listed_without_tokens_and_can_be_removed(): void
    {
        $user = User::factory()->create();
        $state = $this->startConnection($user);
        $this->fakeGoogleAccount();
        $this->get('/api/v1/services/google/callback?code=abc&state='.$state);

        Sanctum::actingAs($user);
        $response = $this->getJson('/api/v1/connections')->assertOk()
            ->assertJsonPath('data.0.service', 'google')
            ->assertJsonPath('data.0.status', 'connected')
            ->assertJsonPath('data.0.account', 'alice@gmail.com');
        $this->assertStringNotContainsString('access-123', $response->getContent());

        $this->deleteJson('/api/v1/connections/google')->assertNoContent();
        $this->assertDatabaseCount('service_connections', 0);
    }

    public function test_a_user_does_not_see_the_connections_of_others(): void
    {
        $state = $this->startConnection(User::factory()->create());
        $this->fakeGoogleAccount();
        $this->get('/api/v1/services/google/callback?code=abc&state='.$state);

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/v1/connections')->assertOk()->assertJsonCount(0, 'data');
    }

    private function startConnection(User $user): string
    {
        Sanctum::actingAs($user);
        $url = $this->getJson('/api/v1/services/google/connect')->json('url');
        parse_str(parse_url($url, PHP_URL_QUERY), $query);

        // The callback comes from a browser redirect, without the AREA token.
        $this->app['auth']->forgetGuards();

        return $query['state'];
    }

    private function fakeGoogleAccount(?string $refreshToken = 'refresh-456'): void
    {
        $account = (new SocialiteUser)
            ->map(['id' => 'google-42', 'email' => 'alice@gmail.com'])
            ->setToken('access-123')
            ->setRefreshToken($refreshToken)
            ->setExpiresIn(3599)
            ->setApprovedScopes(['openid', 'email']);

        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('stateless')->andReturnSelf();
        $provider->shouldReceive('user')->andReturn($account);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }
}
