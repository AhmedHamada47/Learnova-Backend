<?php

namespace App\Listeners;

use App\Services\Tenant\CDC\CdcConnectorService;
use Illuminate\Support\Facades\Log;
use Stancl\Tenancy\Events\DatabaseMigrated;
use Stancl\Tenancy\Events\TenantCreated;
use Stancl\Tenancy\Events\TenantDeleted;

class TenantEventsListener
{
    /**
     * Create the event listener.
     */
    public function __construct(protected CdcConnectorService $cdcService)
    {
    }

    /**
     * Handle tenant database migrated event.
     * This is the best place to create the connector as the database is fully setup.
     */
    public function handleDatabaseMigrated(DatabaseMigrated $event): void
    {
        $tenant = $event->tenant;
        $tenantId = $tenant->id;
        $dbName = 'tenant' . $tenantId . '_' . str_replace(' ', '_', env('APP_NAME', 'ess'));

        Log::info("Setting up CDC connector for tenant {$tenantId} after database migration");

        $this->cdcService->createConnector($tenantId, $dbName);
    }

    /**
     * Handle tenant deleted event.
     */
    public function handleTenantDeleted(TenantDeleted $event): void
    {
        $tenant = $event->tenant;
        $tenantId = $tenant->id;

        Log::info("Removing CDC connector for tenant {$tenantId}");

        $this->cdcService->deleteConnector($tenantId);
    }
}
