<?php

namespace App\Console\Commands;

use App\Models\Central\Tenant;
use Illuminate\Console\Command;

class TenantsMaintenanceMode extends Command
{
    protected $signature = 'tenants:maintenance-mode {--on : Turn on maintenance mode} {--off : Turn off maintenance mode} {--tenants= : The tenants to apply the maintenance mode}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Put tenants in maintenance mode or take them out of maintenance mode';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $on = $this->option('on');
        $off = $this->option('off');
        $tenants = $this->option('tenants');

        if ($on && $off) {
            $this->error('You can only turn on or off maintenance mode, not both at the same time.');
            return;
        }

        if (!$on && !$off) {
            $this->error('You must specify if you want to turn on or off maintenance mode.');
            return;
        }

        if (!$tenants) {
            $this->error('You must specify the tenants to apply the maintenance mode.');
            return;
        }

        $tenants = explode(',', $tenants);

        foreach ($tenants as $tenantId) {
            $this->info('Setting maintenance mode for tenant ' . $tenantId);

            $tenant = Tenant::find($tenantId);
            if (!$tenant) {
                $this->error('Tenant ' . $tenantId . ' not found.');
                continue;
            }
            if ($on) {
                $tenant->putDownForMaintenance();
            } else {
                $tenant->update(['maintenance_mode' => null]);
            }
        }
    }
}
