<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Mail\ConfirmNewEmail;
use App\Mail\EmailChanged;
use App\Rules\LastingEmail;
use App\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/**
 * Changes a verified address. The new one only counts once the link sent to it is opened.
 */
final class ChangeEmailController extends Controller
{
    private const int LINK_WORKS_FOR_MINUTES = 60;

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        // Stored lowercase, as at sign-up.
        $request->merge(['email' => mb_strtolower(mb_trim($request->string('email')->toString()))]);
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255', Rule::notIn([$user->email]), Rule::unique('users'), new LastingEmail()],
            'password' => ['required', 'current_password'],
        ], ['email.not_in' => 'This is already your email.']);

        $link = URL::temporarySignedRoute('settings.email.confirm', now()->addMinutes(self::LINK_WORKS_FOR_MINUTES), [
            'user' => $user->id,
            'email' => $validated['email'],
            'stamp' => $this->stamp($user),
        ]);
        Mail::to($validated['email'])->send(new ConfirmNewEmail($link));

        return redirect('/settings')->with('success', "Open the link we sent to {$validated['email']} to finish.");
    }

    public function confirm(Request $request, int $user): RedirectResponse
    {
        /** @var User $current */
        $current = $request->user();
        abort_unless($current->id === $user, Response::HTTP_FORBIDDEN);

        $email = $request->string('email')->toString();
        if (! hash_equals($this->stamp($current), $request->string('stamp')->toString())) {
            return redirect('/settings')->with('error', 'That link no longer works. Please ask for a new one.');
        }

        if (User::query()->where('email', $email)->exists()) {
            return redirect('/settings')->with('error', 'Another account uses that email now.');
        }

        $previous = $current->email;
        $current->forceFill(['email' => $email, 'email_verified_at' => now()])->save();
        // After the response: the change is made, so a mail problem must not look like it failed.
        defer(fn () => Mail::to($previous)->send(new EmailChanged($email)));

        return redirect('/settings')->with('success', "Your email is now {$email}.");
    }

    /**
     * Ties a link to the address and password it was asked with, so changing either cancels it.
     */
    private function stamp(User $user): string
    {
        return hash_hmac('sha256', $user->email . '|' . $user->password, (string) config('app.key'));
    }
}
