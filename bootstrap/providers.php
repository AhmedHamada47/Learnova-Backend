<?php

return [
    App\Providers\AppServiceProvider::class,
    App\Providers\TenancyServiceProvider::class,
    App\Providers\Filament\FilamentServiceProvider::class,
    App\Providers\Filament\CentralPanelProvider::class,
    App\Providers\Filament\TenantPanelProvider::class,
    App\Providers\TenantFilesystemServiceProvider::class,
    App\Providers\EventServiceProvider::class,
    App\Providers\PDFServiceProvider::class,
    App\Providers\RouteServiceProvider::class,
];
