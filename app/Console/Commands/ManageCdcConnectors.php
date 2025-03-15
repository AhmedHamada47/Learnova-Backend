<?php

namespace App\Console\Commands;

use App\Models\Central\Tenant;
use App\Services\Tenant\CDC\CdcConnectorService;
use Illuminate\Console\Command;

class ManageCdcConnectors extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cdc:connectors
                            {action : Action to perform (create, delete, list, status)}
                            {--tenant= : Tenant ID or "all" for all tenants}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Manage CDC connectors for tenant databases';

    /**
     * Execute the console command.
     */
    public function handle(CdcConnectorService $cdcService)
    {
        $action = $this->argument('action');

        if ($action === 'list') {
            $this->listConnectors($cdcService);
            return;
        }

        $tenantOption = $this->option('tenant');

        if (!$tenantOption && in_array($action, ['create', 'delete', 'status'])) {
            $this->error("The --tenant option is required for the {$action} action.");
            return 1;
        }

        if ($tenantOption === 'all') {
            // Process all tenants
            $tenants = Tenant::all();

            if ($tenants->isEmpty()) {
                $this->info("No tenants found.");
                return;
            }

            $this->info("Processing {$action} for all tenants...");
            $bar = $this->output->createProgressBar(count($tenants));
            $bar->start();

            foreach ($tenants as $tenant) {
                $this->processTenant($cdcService, $action, $tenant);
                $bar->advance();
            }

            $bar->finish();
            $this->newLine();
            $this->info("Completed {$action} for all tenants.");
        } else {
            // Process a single tenant
            $tenantId = (int) $tenantOption;
            $tenant = Tenant::find($tenantId);

            if (!$tenant) {
                $this->error("Tenant with ID {$tenantId} not found.");
                return 1;
            }

            $this->processTenant($cdcService, $action, $tenant);
        }
    }

    /**
     * Process a tenant based on the action
     */
    protected function processTenant(CdcConnectorService $cdcService, string $action, Tenant $tenant): void
    {
        $tenantId = $tenant->id;
        $dbName = 'tenant' . $tenantId . '_' . str_replace(' ', '_', env('APP_NAME', 'ess'));

        switch ($action) {
            case 'create':
                $result = $cdcService->createConnector($tenantId, $dbName);
                $this->info($result
                    ? "Created connector for tenant {$tenantId}"
                    : "Failed to create connector for tenant {$tenantId}");
                break;

            case 'delete':
                $result = $cdcService->deleteConnector($tenantId);
                $this->info($result
                    ? "Deleted connector for tenant {$tenantId}"
                    : "Failed to delete connector for tenant {$tenantId}");
                break;

            case 'status':
                $status = $cdcService->getConnectorStatus($tenantId);
                $this->info("Status for tenant {$tenantId}:");
                $this->line(json_encode($status, JSON_PRETTY_PRINT));
                break;
        }
    }

    /**
     * List all connectors
     */
    protected function listConnectors(CdcConnectorService $cdcService): void
    {
        $connectors = $cdcService->listConnectors();

        if (empty($connectors)) {
            $this->info("No connectors found.");
            return;
        }

        $this->info("CDC Connectors:");
        foreach ($connectors as $connector) {
            $this->line(" - {$connector}");
        }
    }
}
