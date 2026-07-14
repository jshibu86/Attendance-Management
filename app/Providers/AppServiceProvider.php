<?php

namespace App\Providers;

use App\cms\configuration\Models\CompanySetting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        View::composer(['layouts.app', 'cms.partials.sidebar'], function ($view) {
            $settings = null;

            try {
                if (Schema::hasTable('company_settings')) {
                    $settings = CompanySetting::current();
                }
            } catch (\Throwable $exception) {
                $settings = null;
            }

            $view->with('companySettings', $settings);
        });
    }
}
