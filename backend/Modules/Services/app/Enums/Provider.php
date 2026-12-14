<?php

namespace Modules\Services\Enums;

/**
 * A service the user can connect with OAuth2.
 *
 * Add a case here (and its Socialite driver) to make a new service connectable.
 */
enum Provider: string
{
    case Google = 'google';

    /**
     * The rights asked to the user: only what our Actions and REActions use.
     *
     * @return list<string>
     */
    public function scopes(): array
    {
        return match ($this) {
            self::Google => [
                'openid',
                'email',
                'https://www.googleapis.com/auth/gmail.readonly',   // Action: mail received on the weekend
                'https://www.googleapis.com/auth/gmail.compose',    // REAction: prepare a draft
                'https://www.googleapis.com/auth/calendar.events',  // REAction: block a time slot
            ],
        };
    }

    /**
     * Extra parameters of the authorization URL.
     *
     * @return array<string, string>
     */
    public function authParameters(): array
    {
        return match ($this) {
            // offline: get a refresh token. consent: Google only gives the
            // refresh token again if the consent screen is shown again.
            self::Google => ['access_type' => 'offline', 'prompt' => 'consent'],
        };
    }
}
