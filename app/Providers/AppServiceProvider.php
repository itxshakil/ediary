<?php

declare(strict_types=1);

namespace App\Providers;

use App\Http\Responses\LoggedInWithPasskey;
use App\Support\ClientNetwork;
use App\User;
use Carbon\CarbonInterval;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Laravel\Passkeys\Contracts\PasskeyLoginResponse;
use Laravel\Passkeys\Passkeys;
use Laravel\Passport\Passport;
use Override;

final class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    #[Override]
    public function register(): void
    {
        // Stack traces in the logs would otherwise quote the start of what people typed.
        if (! config('app.debug')) {
            ini_set('zend.exception_ignore_args', '1');
        }

        // Read when Passport registers its routes, so it can't wait for boot().
        Passport::$deviceCodeGrantEnabled = false;

        Passkeys::useUserModel(User::class);
        $this->app->singleton(PasskeyLoginResponse::class, LoggedInWithPasskey::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::defaultView('pagination.default');
        $this->configureConnectedApps();
        $this->limitPublicForms();

        // Canonicals, sitemap and links must name APP_URL, not whatever path the host rewrote the request to.
        $root = (string) config('app.url');
        URL::forceRootUrl($root);
        if (str_starts_with($root, 'https://')) {
            URL::forceScheme('https');
        }
    }

    /**
     * Tries a minute from one network on the forms anyone can send. Roomy enough for a classroom or
     * a mobile network sharing one address; LoginController counts wrong passwords per account.
     */
    private function limitPublicForms(): void
    {
        $forms = ['login' => [30, 'login'], 'register' => [10, 'email'], 'password-reset' => [10, 'email'], 'contact' => [5, 'message'], 'passkeys' => [60, 'credential']];

        foreach ($forms as $name => [$perMinute, $field]) {
            RateLimiter::for($name, fn (Request $request): Limit => Limit::perMinute($perMinute)
                ->by(ClientNetwork::of($request))
                ->response(function (Request $request, array $headers) use ($field): JsonResponse|RedirectResponse {
                    $message = __('auth.too_many_tries', ['seconds' => $headers['Retry-After']]);

                    return $request->expectsJson()
                        ? response()->json(['message' => $message, 'errors' => [$field => [$message]]], Response::HTTP_TOO_MANY_REQUESTS, $headers)
                        : back()->withInput($request->except(['password', 'password_confirmation']))->withErrors([$field => $message]);
                }));
        }
    }

    /**
     * Sign-in for AI apps (routes/ai.php). Tokens are short-lived; apps renew them until disconnected
     * or left unused for two months.
     */
    private function configureConnectedApps(): void
    {
        Passport::tokensExpireIn(CarbonInterval::hour());
        Passport::refreshTokensExpireIn(CarbonInterval::months(2));

        Passport::authorizationView(function (array $parameters): Response {
            $address = (string) ($parameters['request']->query('redirect_uri') ?? $parameters['client']->redirect_uris[0]);
            $scheme = parse_url($address, PHP_URL_SCHEME);
            $host = parse_url($address, PHP_URL_HOST);

            return response()->view('connected-apps.authorize', $parameters + [
                'returnsTo' => match (true) {
                    ! in_array($scheme, ['http', 'https'], strict: true) => "the {$scheme} app",
                    in_array($host, ['localhost', '127.0.0.1'], strict: true) => 'an app on this computer',
                    default => $host,
                },
            ]);
        });
    }
}
