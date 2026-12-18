<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Billing\BillingProviderInterface;
use App\Services\Billing\SandboxBillingProvider;
use App\Services\Billing\StripeBillingProvider;
use App\Services\Contracts\ContractProviderInterface;
use App\Services\Contracts\SandboxContractProvider;
use App\Services\Contracts\YousignContractProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ContractProviderInterface::class, function (): ContractProviderInterface {
            $sandbox = (bool) config('services.yousign.sandbox', true);
            $apiKey = (string) config('services.yousign.api_key', '');
            $apiUrl = (string) config('services.yousign.api_url', 'https://api-sandbox.yousign.app/v3');

            if ($sandbox || $apiKey === '' || str_starts_with($apiKey, 'ys_sandbox_')) {
                return new SandboxContractProvider();
            }

            return new YousignContractProvider($apiKey, $apiUrl);
        });

        $this->app->bind(BillingProviderInterface::class, function (): BillingProviderInterface {
            $sandbox = (bool) config('services.stripe.sandbox', true);
            $secret = (string) config('services.stripe.secret', '');

            if ($sandbox || $secret === '' || str_starts_with($secret, 'sk_test_sandbox_')) {
                return new SandboxBillingProvider();
            }

            return new StripeBillingProvider($secret);
        });
    }

    public function boot(): void
    {
        Gate::define('access-sales', fn (User $user): bool => $user->canAccessSales());

        if (app()->environment('production') && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        RateLimiter::for('sales-login', function (Request $request): Limit {
            return Limit::perMinute(5)->by((string) $request->ip());
        });

        RateLimiter::for('onboarding-register', function (Request $request): Limit {
            return Limit::perMinute(5)->by((string) $request->ip());
        });
    }
}
