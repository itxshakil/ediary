<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\ConnectedApp;
use App\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A valid token isn't enough: the writer must still list the app among their connected apps.
 */
final class EnsureAppIsConnected
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User $user */
        $user = $request->user();
        $app = $user->connectedApps()
            ->where('client_id', $user->currentAccessToken()->oauth_client_id ?? null)
            ->first();

        abort_if($app === null, Response::HTTP_UNAUTHORIZED, 'This app is not connected to the diary.');

        // Settings only shows roughly when, so a busy app doesn't need a write for every call.
        if ($app->last_used_at === null || $app->last_used_at->lt(now()->subMinutes(5))) {
            $app->update(['last_used_at' => now()]);
        }

        $request->attributes->set(ConnectedApp::class, $app);

        return $next($request);
    }
}
