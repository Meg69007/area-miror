<?php

namespace Modules\Services\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Modules\Services\Enums\Provider;

/**
 * The OAuth "state": a random value sent to the provider and checked when the
 * user comes back on the callback.
 *
 * The callback is a browser redirect: it does not carry the user's API token.
 * So the state also tells us which AREA user started the connection. It is
 * kept a few minutes and can be used only once (protection against CSRF and
 * replay).
 */
class OAuthStateStore
{
    public function issue(int $userId, Provider $provider): string
    {
        $state = Str::random(64);

        Cache::put($this->key($state), [
            'user_id' => $userId,
            'provider' => $provider->value,
        ], (int) config('services.oauth.state_ttl', 600));

        return $state;
    }

    /**
     * Return the user id the state was issued for, or null if the state is
     * unknown, expired, already used or issued for another provider.
     */
    public function consume(?string $state, Provider $provider): ?int
    {
        if (! is_string($state) || $state === '') {
            return null;
        }

        $data = Cache::pull($this->key($state));

        if (! is_array($data) || $data['provider'] !== $provider->value) {
            return null;
        }

        return (int) $data['user_id'];
    }

    private function key(string $state): string
    {
        return 'oauth_state:'.hash('sha256', $state);
    }
}
