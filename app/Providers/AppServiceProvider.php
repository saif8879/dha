<?php

namespace App\Providers;

use App\Services\Storage\MediaS3Adapter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);
        // Laravel's default page numbers expect Tailwind, which these server-rendered pages do not load.
        Paginator::defaultView('pagination.dhanode');
        Paginator::defaultSimpleView('pagination.dhanode');
        // SECURITY: only full-access app tokens may authenticate through auth:sanctum.
        // Short-lived 'login-otp' and 'registration' tokens are checked manually by the
        // auth flow and must never open protected API routes on their own.
        // A suspended or deactivated account loses API access at once, not only at its next login.
        Sanctum::authenticateAccessTokensUsing(
            fn ($accessToken, bool $isValid): bool => $isValid
                && in_array('*', (array) $accessToken->abilities, true)
                && ($accessToken->tokenable?->status ?? null) === 'active'
        );
        // SECURITY (second pass): a ceiling on API calls per signed-in user, so one account (or a stolen token)
        // cannot hammer or bulk-copy the API. Webhooks and public routes are not counted here.
        RateLimiter::for('api', function (Request $request) {
            $perMinute = (int) config('launch.api_requests_per_user_per_minute', 600);

            return $request->user() && $perMinute > 0
                ? Limit::perMinute($perMinute)->by('api-user:'.$request->user()->getAuthIdentifier())
                : Limit::none();
        });
        Storage::extend('media-s3', function ($app, $config) {
            $base = $app['filesystem']->build(array_merge($config, ['driver' => 's3']));

            return new MediaS3Adapter(
                $base->getDriver(), $base->getAdapter(), $config, $base->getClient()
            );
        });
        $this->app->booted(fn () => $this->loadRoutesFrom(base_path('routes/media.php')));
    }
}
