<?php

namespace Modules\Services\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Services\Enums\Provider;
use Modules\Services\Models\ServiceConnection;

/**
 * The services the current user has connected. Tokens are never returned.
 */
class ConnectionsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $connections = ServiceConnection::query()
            ->where('user_id', $request->user()->id)
            ->orderBy('provider')
            ->get()
            ->map(fn (ServiceConnection $c) => [
                'service' => $c->provider->value,
                'status' => $c->status,
                'account' => $c->provider_email,
                'scopes' => $c->scopes,
                'connected_at' => $c->created_at?->toIso8601String(),
            ]);

        return response()->json(['data' => $connections]);
    }

    /**
     * Disconnect a service. Revoking the token at the provider comes with
     * SEC-GDPR (P12).
     */
    public function destroy(Request $request, Provider $provider): Response
    {
        ServiceConnection::query()
            ->where('user_id', $request->user()->id)
            ->where('provider', $provider->value)
            ->delete();

        return response()->noContent();
    }
}
