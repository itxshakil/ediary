<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The signed-in writer's own followers and the people asking to become one.
 */
final class FollowerController extends Controller
{
    public function accept(Request $request, User $user): RedirectResponse
    {
        $requests = $request->user()->profile->followRequests();
        $requests->findOrFail($user->id);
        $requests->updateExistingPivot($user->id, ['accepted_at' => now()]);

        return back()->with('success', "@{$user->username} can now read your followers-only entries.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $request->user()->profile->followLinks()->detach($user->id);

        return back()->with('success', "@{$user->username} was removed.");
    }
}
