<?php

declare(strict_types=1);

use App\Http\Middleware\RedirectToCanonicalUrl;
use App\Http\Middleware\RequestLogger;
use App\Http\Middleware\SecurityHeaders;
use App\Services\Core\ErrorReporter;
use App\Support\PendingImport;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use League\OAuth2\Server\Exception\OAuthServerException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Mail clients' one-click unsubscribe posts without a session; the signed URL authorises it.
        // "Remind me later" on a notification is signed as well.
        // The system share sheet posts without a token too; that route saves nothing.
        $middleware->validateCsrfTokens(except: ['reminders/unsubscribe/*', 'reminders/later/*', 'share']);

        // A changed password signs every other browser out.
        $middleware->authenticateSessions();

        $middleware
            ->prepend(RedirectToCanonicalUrl::class)
            ->append(SecurityHeaders::class)
            ->append(RequestLogger::class);
    })
    ->withSchedule(function (Schedule $schedule): void {
        // Each run reaches the people for whom it is now the hour they chose, wherever they are.
        $schedule->command('diary:send-reminders')->everyThirtyMinutes();
        $schedule->command('accounts:warn-unverified')->dailyAt('05:00');
        $schedule->command('passport:purge')->daily();
        $schedule->command('apps:prune')->daily();
        // Backups someone chose but never confirmed.
        $schedule->call(fn () => app(PendingImport::class)->prune())->name('imports:prune')->everyTenMinutes();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReportDuplicates()
            // An expired or unknown token on /mcp is routine: the app just signs in again.
            ->dontReport(OAuthServerException::class)
            // Someone asked for an email and it couldn't be sent: say so where they asked.
            ->render(fn (TransportExceptionInterface $exception, Request $request): ?RedirectResponse => $request->expectsJson() ? null : back()
                ->withInput($request->except(['password', 'password_confirmation', 'current-password']))
                ->with('error', "We couldn't send the email. Please try again in a few minutes."))
            ->report(function (Throwable $throwable): void {
                if (app()->isProduction() || app()->environment('staging')) {
                    app(ErrorReporter::class)->report($throwable);
                }
            });
    })->create();
