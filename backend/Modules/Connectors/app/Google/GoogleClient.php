<?php

namespace Modules\Connectors\Google;

use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Modules\Services\Enums\Provider;
use Modules\Services\Exceptions\ReconnectRequired;
use Modules\Services\Support\ServiceTokens;

/**
 * Calls Google APIs on behalf of an AREA user.
 */
class GoogleClient
{
    public const GMAIL = 'https://gmail.googleapis.com/gmail/v1/users/me';

    public const CALENDAR = 'https://www.googleapis.com/calendar/v3';

    public function __construct(private readonly ServiceTokens $tokens) {}

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     *
     * @throws ReconnectRequired
     * @throws RequestException on other API errors
     */
    public function send(int $userId, string $method, string $url, array $body = []): array
    {
        $response = $this->call($method, $url, $body, $this->tokens->accessTokenFor($userId, Provider::Google));

        // 401 with a token we believed valid (revoked, clock skew...): renew
        // once and retry. If renewal fails, ReconnectRequired is thrown.
        if ($response->status() === 401) {
            $response = $this->call($method, $url, $body, $this->tokens->refreshFor($userId, Provider::Google));
        }

        return $response->throw()->json() ?? [];
    }

    /** @param array<string, mixed> $body */
    private function call(string $method, string $url, array $body, string $token): Response
    {
        $request = Http::withToken($token)->acceptJson()->timeout(15);

        return $method === 'GET' ? $request->get($url) : $request->send($method, $url, ['json' => $body]);
    }
}
