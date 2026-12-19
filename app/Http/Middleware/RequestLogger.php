<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ViewErrorBag;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logs one line per request: who asked for which route, how it went and how long it took.
 *
 * Diary entries are encrypted at rest, so nothing a person typed may end up here: no bodies, query
 * strings or responses. Routes are logged as their pattern because some paths carry secrets, such
 * as password reset tokens.
 */
final class RequestLogger
{
    public const string X_REQUEST_ID = 'X-Request-ID';

    private const array SLOW_REQUEST_LEVELS = ['critical' => 10000, 'error' => 2000, 'warning' => 1000];

    private const array ASSET_EXTENSIONS = ['css', 'js', 'jpg', 'jpeg', 'png', 'gif'];

    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = hrtime(as_number: true);
        $requestId = (string) random_int(100000, 999999);

        Context::add('request_id', $requestId);
        $request->headers->set(self::X_REQUEST_ID, $requestId);

        /** @var Response $response */
        $response = $next($request);
        $response->headers->set(self::X_REQUEST_ID, $requestId);

        if (! in_array(pathinfo($request->getPathInfo(), PATHINFO_EXTENSION), self::ASSET_EXTENSIONS, strict: true)) {
            $this->log($request, $response, (int) round((hrtime(as_number: true) - $startedAt) / 1_000_000));
        }

        return $response;
    }

    private function log(Request $request, Response $response, int $duration): void
    {
        $level = array_find_key(self::SLOW_REQUEST_LEVELS, fn (int $threshold): bool => $duration >= $threshold) ?? 'info';

        Log::channel('request')->log($level, sprintf('%s %s', $request->method(), $request->route()?->uri() ?? '(no route)'), array_filter([
            'status' => $response->getStatusCode(),
            'duration_ms' => $duration,
            'user_id' => $request->user()?->getAuthIdentifier(),
            'ip' => $request->ip(),
            'invalid_fields' => $this->invalidFields($request, $response),
        ], fn (mixed $value): bool => $value !== null && $value !== []));
    }

    /**
     * Names of the fields that failed validation, never their values or messages.
     *
     * @return array<int, string>
     */
    private function invalidFields(Request $request, Response $response): array
    {
        if (! $response->isRedirection() || ! $request->hasSession()) {
            return [];
        }

        $errors = $request->session()->get('errors');

        return $errors instanceof ViewErrorBag ? $errors->getBag('default')->keys() : [];
    }
}
