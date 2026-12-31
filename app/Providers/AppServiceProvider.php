<?php

namespace App\Providers;

use App\Services\Licensing\LicensePublicKey;
use App\Services\Licensing\LicenseVerifier;
use App\Services\Licensing\MachineIdProvider;
use App\Services\Licensing\NativeMachineIdProvider;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(MachineIdProvider::class, NativeMachineIdProvider::class);
        $this->app->singleton(LicenseVerifier::class, function () {
            return new LicenseVerifier(LicensePublicKey::pem());
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Pagination\Paginator::useBootstrapFive();

        view()->composer('*', function ($view) {
            if (! $view->offsetExists('is_restaurant_branch')) {
                $view->with('is_restaurant_branch', \App\Helpers\BranchHelper::isRestaurantBranch());
            }
        });
    }
}
