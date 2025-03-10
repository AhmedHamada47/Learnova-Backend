<?php

namespace App\Providers\Filament;

use Illuminate\Support\ServiceProvider;

class FilamentServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->app->resolving('filament', function () {
            // Register central panel
            $this->app->register(CentralPanelProvider::class);

            // Register tenant panel
            $this->app->register(TenantPanelProvider::class);
        });
    }
}
