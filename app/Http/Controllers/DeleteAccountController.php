<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\User\DeleteAccountAction;
use App\Mail\AccountDeleted;
use App\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;

final class DeleteAccountController extends Controller
{
    public function show(): View
    {
        return view('settings.delete-account');
    }

    public function destroy(Request $request, DeleteAccountAction $action): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);

        /** @var User $user */
        $user = $request->user();
        [$id, $email] = [$user->id, $user->email];

        // Logging out saves a new remember token, which would bring a deleted person back.
        Auth::logout();
        $action->execute($user);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        defer(fn () => Mail::to($email)->send(new AccountDeleted()));

        return redirect('/')->with('success', 'Your account was deleted.')->with('account_deleted', $id);
    }
}
