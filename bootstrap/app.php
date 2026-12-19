<?php

declare(strict_types=1);

use App\Http\Middleware\RedirectToCanonicalUrl;
use App\Http\Middleware\RequestLogger;
use App\Http\Middleware\SecurityHeaders;
use App\Services\Core\ErrorReporter;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use League\OAuth2\Server\Exception\OAuthServerException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Mail clients' one-click unsubscribe posts without a session; the signed URL authorises it.
        // The system share sheet posts without a token too; that route saves nothing.
        $middleware->validateCsrfTokens(except: ['reminders/unsubscribe/*', 'share']);

        // A changed password signs every other browser out.
        $middleware->authenticateSessions();

        $middleware
            ->prepend(RedirectToCanonicalUrl::class)
            ->append(SecurityHeaders::class)
            ->append(RequestLogger::class);
    })
    ->withSchedule(function (Schedule $schedule): void {
        // Each run reaches the people for whom it is now evening, so it must run every hour.
        $schedule->command('diary:send-reminders')->hourly();
        $schedule->command('passport:purge')->daily();
        $schedule->command('apps:prune')->daily();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReportDuplicates()
            // An expired or unknown token on /mcp is routine: the app just signs in again.
            ->dontReport(OAuthServerException::class)
            ->report(function (Throwable $throwable): void {
                if (app()->isProduction() || app()->environment('staging')) {
                    app(ErrorReporter::class)->report($throwable);
                }
            });
    })->create();
