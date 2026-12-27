<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Events\ProfilePicChanged;
use App\Http\Controllers\Controller;
use App\User;
use Illuminate\Http\Request;

final class UserAvatarController extends Controller
{
    public function store(User $user, Request $request): bool|string
    {
        $profile = $user->profile;
        $this->authorize('update', $profile);

        $request->validate(['image' => ['required', 'image']]);

        $path = $request->file('image')->store('images', 'public');

        // The stored path: the image attribute is a URL.
        $previous = $profile->getRawOriginal('image');
        $profile->update([
            'image' => $path,
        ]);

        if (is_string($previous) && $previous !== '') {
            event(new ProfilePicChanged($previous));
        }

        return $path;
    }
}
