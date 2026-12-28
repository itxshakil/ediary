<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * The page where someone sees, adds and removes their passkeys. The changes themselves go to the routes
 * laravel/passkeys brings (config/passkeys.php).
 */
final class PasskeyController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('settings.passkeys', ['passkeys' => $request->user()->passkeys()->latest()->get()]);
    }
}
