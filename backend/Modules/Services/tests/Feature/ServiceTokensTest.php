<?php

namespace Modules\Services\Tests\Feature;

use App\Models\User;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\Token;
use Mockery;
use Modules\Services\Enums\Provider;
use Modules\Services\Exceptions\ReconnectRequired;
use Modules\Services\Models\ServiceConnection;
use Modules\Services\Support\ServiceTokens;
use Tests\TestCase;

class ServiceTokensTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_valid_token_is_returned_as_is(): void
    {
        $connection = $this->connection(expiresAt: now()->addHour());
        Socialite::shouldReceive('driver')->never();

        $this->assertSame('old-access', $this->tokens()->accessTokenFor($connection->user_id, Provider::Google));
    }

    public function test_an_expired_token_is_renewed_and_saved(): void
    {
        $connection = $this->connection(expiresAt: now()->subMinute());
        // The provider rotates the refresh token.
        $this->refreshReturns(new Token('new-access', 'new-refresh', 3599, []));

        $this->assertSame('new-access', $this->tokens()->accessTokenFor($connection->user_id, Provider::Google));

        $connection->refresh();
        $this->assertSame('new-access', $connection->access_token);
        $this->assertSame('new-refresh', $connection->refresh_token);
        $this->assertTrue($connection->expires_at->isFuture());
    }

    public function test_the_refresh_token_is_kept_when_the_provider_does_not_send_a_new_one(): void
    {
        $connection = $this->connection(expiresAt: now()->subMinute());
        // No new refresh token in the answer: the stored one must be kept.
        $this->refreshReturns(new Token('new-access', '', 3599, []));

        $this->tokens()->accessTokenFor($connection->user_id, Provider::Google);

        $this->assertSame('old-refresh', $connection->refresh()->refresh_token);
    }

    public function test_a_revoked_access_marks_the_service_as_reconnect_required(): void
    {
        $connection = $this->connection(expiresAt: now()->subMinute());
        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('refreshToken')->once()->andThrow(new ClientException(
            'invalid_grant', new Request('POST', 'https://oauth2.googleapis.com/token'), new Response(400),
        ));
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        try {
            $this->tokens()->accessTokenFor($connection->user_id, Provider::Google);
            $this->fail('ReconnectRequired was not thrown.');
        } catch (ReconnectRequired) {
            $this->assertSame(ServiceConnection::STATUS_RECONNECT_REQUIRED, $connection->refresh()->status);
        }

        // Next calls fail at once, without calling Google again.
        $this->expectException(ReconnectRequired::class);
        $this->tokens()->accessTokenFor($connection->user_id, Provider::Google);
    }

    public function test_a_service_that_is_not_connected_needs_a_connection(): void
    {
        $this->expectException(ReconnectRequired::class);

        $this->tokens()->accessTokenFor(User::factory()->create()->id, Provider::Google);
    }

    private function tokens(): ServiceTokens
    {
        return app(ServiceTokens::class);
    }

    private function refreshReturns(Token $token): void
    {
        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('refreshToken')->once()->with('old-refresh')->andReturn($token);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    private function connection($expiresAt): ServiceConnection
    {
        return ServiceConnection::create([
            'user_id' => User::factory()->create()->id,
            'provider' => 'google',
            'access_token' => 'old-access',
            'refresh_token' => 'old-refresh',
            'expires_at' => $expiresAt,
            'scopes' => [],
        ]);
    }
}
