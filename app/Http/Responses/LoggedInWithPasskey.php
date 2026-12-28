<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Support\Analytics;
use App\User;
use Illuminate\Http\JsonResponse;
use Laravel\Passkeys\Contracts\PasskeyLoginResponse;

/**
 * Finishes a passkey login the way LoginController finishes one with a password.
 */
final readonly class LoggedInWithPasskey implements PasskeyLoginResponse
{
    public function __construct(private Analytics $analytics) {}

    public function toResponse($request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->followTimezone($request->input('timezone'));

        $this->analytics->track('login', ['method' => 'passkey']);

        return response()->json(['redirect' => redirect()->intended('/home')->getTargetUrl()]);
    }
}
