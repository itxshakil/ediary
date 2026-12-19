<?php

declare(strict_types=1);

namespace App\Providers;

use Carbon\CarbonInterval;
use Illuminate\Http\Response;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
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
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::defaultView('pagination.default');
        $this->configureConnectedApps();

        // Canonicals, sitemap and links must name APP_URL, not whatever path the host rewrote the request to.
        $root = (string) config('app.url');
        URL::forceRootUrl($root);
        if (str_starts_with($root, 'https://')) {
            URL::forceScheme('https');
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
