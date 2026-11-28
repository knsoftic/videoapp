<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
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
        // Keeps unique indexes within older MySQL limits (some aaPanel servers run MySQL 5.6).
        Schema::defaultStringLength(191);

        // Brand (name, colours, theme) set in the admin panel, available in every layout
        View::composer(['layouts.app', 'layouts.admin', 'app'], function ($view) {
            $view->with('brand', Setting::brand());
        });
    }
}
