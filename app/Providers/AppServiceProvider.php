<?php

namespace App\Providers;

use App\Catalog\PortCatalog;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(PortCatalog::class, fn (): PortCatalog => new PortCatalog(
            config('ports.data_path'),
            config('ports.top_package_count'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
