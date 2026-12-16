<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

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
        \Illuminate\Pagination\Paginator::useBootstrapFive();

        view()->composer('*', function ($view) {
            if (! $view->offsetExists('is_restaurant_branch')) {
                $view->with('is_restaurant_branch', \App\Helpers\BranchHelper::isRestaurantBranch());
            }
        });
    }
}
