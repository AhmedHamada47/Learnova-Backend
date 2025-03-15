<?php

namespace App\Providers;

use App\Listeners\TenantEventsListener;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Stancl\Tenancy\Events\DatabaseMigrated;
use Stancl\Tenancy\Events\TenantDeleted;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        // Tenant events
        DatabaseMigrated::class => [
            TenantEventsListener::class . '@handleDatabaseMigrated',
        ],
        TenantDeleted::class => [
            TenantEventsListener::class . '@handleTenantDeleted',
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
