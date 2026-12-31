<?php

namespace App\Providers;

use App\Http\Middleware\RequireInternalToken;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/user/dashboard';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            // The bots share an IP with the pages, whose polling would use up their requests
            if (RequireInternalToken::hasValidToken($request)) {
                return Limit::none();
            }

            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Each answer has the shape that the script of its page reads
        RateLimiter::for('messages', fn (Request $request) => Limit::perMinute(30)->by($request->user()->id)
            ->response(fn (Request $request, array $headers) => response()->json([
                'success' => false,
                'error' => 'You are sending messages too fast. Please wait a minute and try again.',
            ], 429, $headers)));

        RateLimiter::for('ratings', fn (Request $request) => Limit::perMinute(10)->by($request->user()->id)
            ->response(fn (Request $request, array $headers) => response()->json([
                'success' => false,
                'message' => 'You are rating too fast. Please wait a minute and try again.',
            ], 429, $headers)));

        RateLimiter::for('reports', fn (Request $request) => Limit::perHour(10)->by($request->user()->id)
            ->response(function (Request $request, array $headers) {
                $minutes = (int) ceil($headers['Retry-After'] / 60);
                $error = "You have sent too many reports. Please try again in $minutes " . Str::plural('minute', $minutes) . '.';

                return $request->ajax() || $request->expectsJson()
                    ? response()->json(['errors' => ['form' => [$error]]], 429, $headers)
                    : back()->withInput()->with('error', $error)->withHeaders($headers);
            }));

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }
}
