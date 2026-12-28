<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\ChangePasswordAction;
use App\Events\PasswordChanged;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;

final class ChangePasswordController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function showForm(): Factory|View|Application
    {
        return view('auth.passwords.change');
    }

    public function change(Request $request, ChangePasswordAction $action): Redirector|Application|RedirectResponse
    {
        $request->validate($this->rules());

        $action->execute($user = $request->user(), $request->string('password')->toString());

        event(new PasswordChanged($user));

        // Passkeys outlive the password. Someone locking an intruder out should see which ones can still get in.
        if ($user->hasPasskeysEnabled()) {
            $request->session()->passwordConfirmed();

            return redirect()->route('passkeys')->with('success', 'Password changed. These passkeys still work.');
        }

        return redirect('/home')->with('flash', 'Password changed.');
    }

    /**
     * Get the password confirmation validation rules.
     *
     * @return array<string, string[]>
     */
    private function rules(): array
    {
        return [
            'current-password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }
}
