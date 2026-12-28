<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class FollowController
{
    public function store(Request $request, User $user): Response
    {
        abort_if($user->is($request->user()), Response::HTTP_FORBIDDEN);

        // Asks to follow, or takes back the request or the follow.
        $user->profile->followLinks()->toggle($request->user()->id);

        return response()->noContent();
    }
}
