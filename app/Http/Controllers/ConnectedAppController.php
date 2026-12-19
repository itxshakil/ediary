<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Passport\Http\Controllers\ApproveAuthorizationController;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\HttpFoundation\Response;

final class ConnectedAppController
{
    /**
     * Records what the writer allowed, then lets Passport send the app its code. Passport checks
     * auth_token first, so nothing is recorded for a stale or forged form.
     */
    public function approve(Request $request, ApproveAuthorizationController $passport, ResponseInterface $psrResponse): Response
    {
        $validated = $request->validate(['client_id' => ['required', 'uuid', 'exists:oauth_clients,id']]);
        $response = $passport->approve($request, $psrResponse);

        $request->user()->connectedApps()->updateOrCreate(
            ['client_id' => $validated['client_id']],
            ['can_read' => $request->boolean('can_read')],
        );

        return $response;
    }

    public function update(Request $request, int $app): RedirectResponse
    {
        $connected = $request->user()->connectedApps()->findOrFail($app);
        $connected->update(['can_read' => $request->boolean('can_read')]);

        return $this->settings($connected->can_read ? 'The app can read your entries now.' : 'The app can no longer read your entries.');
    }

    public function destroy(Request $request, int $app): RedirectResponse
    {
        $request->user()->connectedApps()->findOrFail($app)->disconnect();

        return $this->settings('App disconnected.');
    }

    private function settings(string $message): RedirectResponse
    {
        return redirect(url('/settings') . '#connected-apps')->with('success', $message);
    }
}
