<?php

declare(strict_types=1);

namespace App\Services\Core;

use App\Http\Middleware\RequestLogger;
use App\Mail\ExceptionOccurred;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

final class ErrorReporter
{
    public function report(Throwable $exception): void
    {
        $recipients = $this->validRecipients();
        if ($recipients === []) {
            Log::error('ErrorReporter: No valid developer emails configured.');

            return;
        }

        $key = $this->rateLimitKey($exception);

        if (Cache::add($key, value: true, ttl: now()->addMinutes(5)) === false) {
            return;
        }

        $payload = $this->buildPayload($exception, request());

        try {
            Mail::to($recipients)->send(new ExceptionOccurred($payload));
        } catch (Throwable $throwable) {
            Log::error('ErrorReporter: Failed to send exception email.', [
                'exception' => $throwable->getMessage(),
            ]);
        }
    }

    /**
     * @return array<int, string>
     */
    private function validRecipients(): array
    {
        $emails = config('mail.support.address', []);

        if (is_string($emails)) {
            $emails = explode(',', $emails);
        }

        if (! is_array($emails)) {
            return [];
        }

        return array_values(array_filter(
            array_map(static fn ($email): string => mb_trim((string) $email), $emails),
            static fn (string $email): string|false => filter_var($email, FILTER_VALIDATE_EMAIL),
        ));
    }

    private function rateLimitKey(Throwable $exception): string
    {
        // Every failed query is thrown from the same line of the framework, so the SQL tells them apart.
        $query = $exception instanceof QueryException ? $exception->getCode() . $exception->getSql() : '';

        return 'exception:' . md5($exception::class . $exception->getFile() . $exception->getLine() . $query);
    }

    /**
     * Describes the failure without anything the person typed: diary entries must not be emailed.
     *
     * @return array<string, mixed>
     */
    private function buildPayload(Throwable $exception, ?Request $request): array
    {
        return [
            'message_short' => class_basename($exception),
            'message' => $this->message($exception),
            'file' => basename($exception->getFile()),
            'line' => $exception->getLine(),
            'trace' => $this->trace($exception),
            'timestamp' => now()->toDateTimeString(),
            'route' => $request?->route()?->uri() ?? '(no route)',
            'method' => $request?->method(),
            'user' => $request?->user()?->getAuthIdentifier(),
            'environment' => app()->environment(),
            'request_id' => $request?->header(RequestLogger::X_REQUEST_ID) ?? 'N/A',
            'ip' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ];
    }

    /**
     * A query's own message repeats its bindings, so only its error code and SQL are kept.
     */
    private function message(Throwable $exception): string
    {
        return $exception instanceof QueryException
            ? sprintf('%s (SQL: %s)', $exception->getCode(), $exception->getSql())
            : $exception->getMessage();
    }

    /**
     * Like getTraceAsString(), but without argument values.
     */
    private function trace(Throwable $exception): string
    {
        return collect($exception->getTrace())
            ->map(fn (array $frame, int $index): string => sprintf(
                '#%d %s(%s): %s%s%s()',
                $index,
                $frame['file'] ?? '[internal]',
                $frame['line'] ?? '-',
                $frame['class'] ?? '',
                $frame['type'] ?? '',
                $frame['function'],
            ))
            ->implode(PHP_EOL);
    }
}
