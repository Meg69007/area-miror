<?php

namespace Modules\Services\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Modules\Services\Enums\Provider;
use Modules\Services\Models\ServiceConnection;
use Modules\Services\Support\OAuthStateStore;
use Throwable;

/**
 * Connecting a service with OAuth2 (authorization code flow).
 *
 * 1. connect():  the client (web or mobile), logged in to AREA, asks for the
 *                provider's consent URL and sends the browser there.
 * 2. callback(): the provider sends the browser back with a code; we check the
 *                state, exchange the code for tokens and store them encrypted.
 */
class OAuthController extends Controller
{
    public function __construct(private readonly OAuthStateStore $states) {}

    /**
     * Get the URL of the provider's consent screen.
     *
     * The client must then open this URL (`window.location = url`). It is
     * returned as JSON, not as a redirect, because the API call carries the
     * AREA token in a header that a browser redirect would not keep.
     */
    public function connect(Request $request, Provider $provider): JsonResponse
    {
        $state = $this->states->issue($request->user()->id, $provider);

        $url = $this->driver($provider)
            // setScopes replaces Socialite's default scopes (e.g. Google's
            // "profile"): we ask only for what we use.
            ->setScopes($provider->scopes())
            ->with([...$provider->authParameters(), 'state' => $state])
            ->redirect()
            ->getTargetUrl();

        return response()->json(['url' => $url]);
    }

    /**
     * The provider redirects the browser here after the consent screen.
     */
    public function callback(Request $request, Provider $provider): RedirectResponse
    {
        // Check the state first: it proves the flow was started by AREA, and
        // tells which AREA user it was for.
        $userId = $this->states->consume($request->query('state'), $provider);

        if ($userId === null) {
            return $this->backToFrontend($provider, error: 'invalid_state');
        }

        // The user clicked "Cancel" on the consent screen.
        if ($request->filled('error')) {
            return $this->backToFrontend($provider, error: 'access_denied');
        }

        try {
            // Exchanges the code (+ client secret) for the tokens, server to server.
            $account = $this->driver($provider)->user();
        } catch (Throwable $e) {
            report($e);

            return $this->backToFrontend($provider, error: 'oauth_failed');
        }

        ServiceConnection::updateOrCreate(
            ['user_id' => $userId, 'provider' => $provider->value],
            [
                'provider_user_id' => (string) $account->getId(),
                'provider_email' => $account->getEmail(),
                'access_token' => $account->token,
                // A provider may not send a refresh token again on a reconnect:
                // keep the previous one in that case.
                'refresh_token' => $account->refreshToken
                    ?: ServiceConnection::where(['user_id' => $userId, 'provider' => $provider->value])->value('refresh_token'),
                'expires_at' => $account->expiresIn ? now()->addSeconds((int) $account->expiresIn) : null,
                // The user may have unchecked some rights on the consent screen.
                'scopes' => $account->approvedScopes ?: $provider->scopes(),
                'status' => ServiceConnection::STATUS_CONNECTED,
            ],
        );

        return $this->backToFrontend($provider);
    }

    private function driver(Provider $provider): AbstractProvider
    {
        // Stateless: the API has no session, we handle the state ourselves.
        return Socialite::driver($provider->value)->stateless();
    }

    private function backToFrontend(Provider $provider, ?string $error = null): RedirectResponse
    {
        $query = http_build_query(array_filter([
            'service' => $provider->value,
            'status' => $error ? 'error' : 'connected',
            'error' => $error,
        ]));

        return redirect()->away(rtrim(config('services.oauth.frontend_url'), '/').'/services?'.$query);
    }
}
