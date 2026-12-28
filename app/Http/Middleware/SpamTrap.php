<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Turns away forms whose hidden field (components/form/spam-trap.blade.php) is filled in: people never
 * see it, but simple bots complete every field. The answer is a plain error, in case a browser's
 * autofill ever fills it for a person.
 */
final class SpamTrap
{
    public const string FIELD = 'website';

    private const string MESSAGE = 'Something went wrong. Please try again.';

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->filled(self::FIELD)) {
            return $next($request);
        }

        // Shows whether the trap catches anything, without keeping what was sent.
        Log::info('The spam trap stopped a form.', ['path' => $request->path()]);

        return $request->expectsJson()
            ? response()->json(['message' => self::MESSAGE, 'errors' => ['email' => [self::MESSAGE]]], Response::HTTP_UNPROCESSABLE_ENTITY)
            : back()->withInput($request->except(['password', 'password_confirmation', self::FIELD]))->withErrors(['email' => self::MESSAGE]);
    }
}
