<?php

namespace App\Providers;

use App\Auth\CustomerUserProvider;
use App\Models\Category;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View as ViewFacade;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\View\View;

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
        Auth::provider('customer-eloquent', function ($app, array $config) {
            return new CustomerUserProvider($app->make(Hasher::class), $config['model']);
        });

        RateLimiter::for('customer-login', function (Request $request) {
            $identifier = hash('sha256', Str::lower(trim((string) $request->input('email'))));

            return Limit::perMinute(5)->by($identifier.'|'.$request->ip());
        });

        RateLimiter::for('customer-register', function (Request $request) {
            return Limit::perMinute(3)->by($request->ip());
        });

        RateLimiter::for('customer-password-email', function (Request $request) {
            return Limit::perMinute(3)->by($request->ip());
        });

        RateLimiter::for('customer-password-reset', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('customer-verification', function (Request $request) {
            return Limit::perMinute(3)->by($request->user()?->id ?? $request->ip());
        });

        RateLimiter::for('customer-cart', function (Request $request) {
            return Limit::perMinute(30)->by($request->user()?->id ?? $request->ip());
        });

        ViewFacade::composer('layouts.public', function (View $view): void {
            $publishedProducts = static function (Builder $query): void {
                $query->where('status', 'active')
                    ->whereNotNull('published_at')
                    ->where('published_at', '<=', now())
                    ->whereHas('variants', fn ($variants) => $variants
                        ->where('is_active', true)
                        ->where('is_legacy_unallocated', false));
            };

            $view->with('footerCategories', Category::query()
                ->where('is_active', true)
                ->whereHas('products', $publishedProducts)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->limit(4)
                ->get(['id', 'name']));
        });
    }
}
