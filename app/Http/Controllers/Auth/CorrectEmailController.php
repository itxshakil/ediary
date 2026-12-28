<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Rules\LastingEmail;
use App\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Someone who mistyped their address at sign-up never gets the verification email, so they can
 * correct it until it is verified.
 */
final class CorrectEmailController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if ($user->hasVerifiedEmail()) {
            return redirect('/home');
        }

        // Stored lowercase, as at sign-up.
        $request->merge(['email' => mb_strtolower(mb_trim($request->string('email')->toString()))]);
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id), new LastingEmail()],
            'password' => ['required', 'current_password'],
        ]);

        $user->update(['email' => $validated['email']]);
        $user->sendEmailVerificationNotification();

        return redirect()->route('verification.notice')->with('success', "We sent a link to {$user->email}.");
    }
}
