<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Privacy;
use App\Http\Requests\UpdateProfileRequest;
use App\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class ProfileController extends Controller
{
    public function show(Request $request, User $user): Application|Factory|View
    {
        $profile = $user->profile()->with('user', 'follower')->firstOrFail();
        $viewer = $request->user();
        $isOwner = $viewer !== null && $viewer->is($user);
        $isFollowing = $viewer !== null && $profile->follower->contains($viewer->id);

        $entries = $user->diaries()->with('tags')->latest();
        $isOwner || $isFollowing
            ? $entries->whereIn('privacy', [Privacy::Public, Privacy::Followers])
            : $entries->public();
        $publicEntries = $entries->paginate(10);

        // Every entry is this person's, whose profile is already loaded.
        $user->setRelation('profile', $profile);
        foreach ($publicEntries as $publicEntry) {
            $publicEntry->setRelation('owner', $user);
        }

        return view('profiles.show', [
            'profile' => $profile,
            'isFollowing' => $isFollowing,
            'hasAsked' => $viewer !== null && $profile->followRequests()->whereKey($viewer->id)->exists(),
            'followRequests' => $isOwner ? $profile->followRequests()->get() : collect(),
            'publicEntries' => $publicEntries,
        ]);
    }

    /**
     * @throws AuthorizationException
     */
    public function update(UpdateProfileRequest $request, User $user): int
    {
        $this->authorize('update', $user->profile);

        // An empty bio arrives as null, which the column doesn't take.
        return $user->profile()->update([...$request->validated(), 'bio' => (string) $request->validated('bio')]);
    }
}
