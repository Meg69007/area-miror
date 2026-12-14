<?php

namespace Modules\Services\Support;

use GuzzleHttp\Exception\ClientException;
use Illuminate\Support\Facades\Cache;
use Laravel\Socialite\Facades\Socialite;
use Modules\Services\Enums\Provider;
use Modules\Services\Exceptions\ReconnectRequired;
use Modules\Services\Models\ServiceConnection;

/**
 * Public entry point of the Services module for the connectors: they ask for
 * a valid access token here and never read the service_connections table.
 *
 * Renews the access token with the refresh token when it is about to expire.
 */
class ServiceTokens
{
    /** Renew a bit before the real expiry, so a token never dies mid-request. */
    private const EXPIRY_MARGIN_SECONDS = 60;

    /**
     * @throws ReconnectRequired when the user must connect the service again
     */
    public function accessTokenFor(int $userId, Provider $provider): string
    {
        $connection = $this->connection($userId, $provider);

        if (! $this->isExpired($connection)) {
            return $connection->access_token;
        }

        // Two workers can need the same token at the same time: only one
        // refreshes, the other waits and then reads the new token.
        return Cache::lock("oauth_refresh:{$connection->id}", 15)->block(10, function () use ($userId, $provider) {
            $connection = $this->connection($userId, $provider);

            return $this->isExpired($connection) ? $this->refresh($connection) : $connection->access_token;
        });
    }

    /**
     * Force a renewal, e.g. when the API answered 401 with a token we
     * believed valid.
     */
    public function refreshFor(int $userId, Provider $provider): string
    {
        return $this->refresh($this->connection($userId, $provider));
    }

    private function connection(int $userId, Provider $provider): ServiceConnection
    {
        $connection = ServiceConnection::query()
            ->where('user_id', $userId)
            ->where('provider', $provider->value)
            ->first();

        if ($connection === null) {
            throw new ReconnectRequired($userId, $provider, 'Service not connected.');
        }

        if ($connection->needsReconnect()) {
            throw new ReconnectRequired($userId, $provider, 'Access was revoked or expired.');
        }

        return $connection;
    }

    private function isExpired(ServiceConnection $connection): bool
    {
        return $connection->expires_at !== null
            && $connection->expires_at->subSeconds(self::EXPIRY_MARGIN_SECONDS)->isPast();
    }

    private function refresh(ServiceConnection $connection): string
    {
        if ($connection->refresh_token === null) {
            $this->markReconnectRequired($connection, 'No refresh token.');
        }

        try {
            $token = Socialite::driver($connection->provider->value)->refreshToken($connection->refresh_token);
        } catch (ClientException $e) {
            // 400/401 (e.g. "invalid_grant"): the user revoked AREA or the
            // refresh token expired. Retrying will not fix it.
            $this->markReconnectRequired($connection, $e->getMessage());
        }
        // Other errors (network, 5xx) are left to bubble up: they are
        // temporary and the job can be retried.

        $connection->forceFill([
            'access_token' => $token->token,
            // Some providers rotate the refresh token: keep the new one,
            // otherwise the next renewal would fail.
            'refresh_token' => $token->refreshToken ?: $connection->refresh_token,
            'expires_at' => $token->expiresIn ? now()->addSeconds((int) $token->expiresIn) : null,
        ])->save();

        return $token->token;
    }

    private function markReconnectRequired(ServiceConnection $connection, string $reason): never
    {
        $connection->forceFill(['status' => ServiceConnection::STATUS_RECONNECT_REQUIRED])->save();

        throw new ReconnectRequired($connection->user_id, $connection->provider, $reason);
    }
}
