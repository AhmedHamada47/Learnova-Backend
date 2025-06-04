<?php

namespace database\seeders;

use App\Models\Central\Tenant;
use App\Models\Central\Domain;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->command->info('🚀 Starting GP-ESS Multi-Tenant Database Seeding...');
        $this->command->info('');

        // Ensure we're working with central connection
        $this->command->info('📊 Ensuring central database connection...');
        
        try {
            // Clean up existing tenants if they exist
            $this->cleanupExistingTenants();
            
            // Create tenants data
            $tenants = $this->createTenants();
            
            // Create and seed tenant databases
            $this->createAndSeedTenantDatabases($tenants);
            
            $this->displaySummary($tenants);
            
        } catch (\Exception $e) {
            $this->command->error('❌ Error during seeding: ' . $e->getMessage());
            $this->command->error('Stack trace: ' . $e->getTraceAsString());
            throw $e;
        }
    }

    /**
     * Clean up existing tenants and their databases
     */
    private function cleanupExistingTenants(): void
    {
        $this->command->info('🧹 Cleaning up existing tenants...');
        
        $existingTenants = Tenant::all();
        
        if ($existingTenants->count() > 0) {
            $this->command->info("   Found {$existingTenants->count()} existing tenant(s). Cleaning up...");
            
            foreach ($existingTenants as $tenant) {
                try {
                    // Delete tenant database if it exists
                    if ($tenant->database()->manager()->databaseExists($tenant->database()->getName())) {
                        $this->command->info("   Deleting database: {$tenant->database()->getName()}");
                        $tenant->database()->manager()->deleteDatabase($tenant->database()->getName());
                    }
                    
                    // Delete tenant record
                    $tenant->delete();
                    
                } catch (\Exception $e) {
                    $this->command->warn("   Warning: Could not clean up tenant {$tenant->id}: " . $e->getMessage());
                }
            }
            
            // Also clean up domains (cascade delete should handle this, but just in case)
            Domain::truncate();
            
            $this->command->info('   ✅ Cleanup completed');
        } else {
            $this->command->info('   No existing tenants found');
        }
    }

    /**
     * Create tenants and their domains
     */
    private function createTenants(): \Illuminate\Database\Eloquent\Collection
    {
        $this->command->info('🏫 Creating tenants and domains...');
        
        // Create first tenant (Academy 1)
        $this->command->info('   Creating Academy 1...');
        $tenant1 = Tenant::create([]);
        
        // Set tenant data using the virtual column approach
        $tenant1->tenant_code = 'academy1';
        $tenant1->name = 'Academy 1';
        $tenant1->description = 'First Academy for Educational Services';
        $tenant1->admin_email = 'admin@academy1.com';
        $tenant1->timezone = 'UTC';
        $tenant1->save();

        // Create domains for first tenant
        $this->createDomainsForTenant($tenant1, 'academy1');

        // Create second tenant (Academy 2)
        $this->command->info('   Creating Academy 2...');
        $tenant2 = Tenant::create([]);
        
        // Set tenant data using the virtual column approach
        $tenant2->tenant_code = 'academy2';
        $tenant2->name = 'Academy 2';
        $tenant2->description = 'Second Academy for Educational Services';
        $tenant2->admin_email = 'admin@academy2.com';
        $tenant2->timezone = 'UTC';
        $tenant2->save();

        // Create domains for second tenant
        $this->createDomainsForTenant($tenant2, 'academy2');

        return Tenant::all();
    }

    /**
     * Create domains for a specific tenant
     */
    private function createDomainsForTenant(Tenant $tenant, string $academyName): void
    {
        $tenantName = $tenant->name ?? "Tenant {$tenant->id}";
        $this->command->info("   Creating domains for {$tenantName}...");
        
        // Production domain
        Domain::create([
            'domain' => "{$academyName}.gp-app.example.com",
            'tenant_id' => $tenant->id,
            'type' => Domain::TYPE_FRONTEND,
        ]);

        // Local testing domain
        Domain::create([
            'domain' => "{$academyName}.localhost",
            'tenant_id' => $tenant->id,
            'type' => Domain::TYPE_FRONTEND,
        ]);

        $this->command->info("   ✅ Domains created for {$tenantName}");
    }

    /**
     * Create tenant databases and run seeders
     */
    private function createAndSeedTenantDatabases($tenants): void
    {
        $this->command->info('');
        $this->command->info('🗄️  Creating tenant databases and running seeders...');
        
        foreach ($tenants as $tenant) {
            $tenantCode = $tenant->tenant_code ?? "tenant{$tenant->id}";
            $tenantName = $tenant->name ?? "Tenant {$tenant->id}";
            $this->command->info("   Processing tenant: {$tenantCode} ({$tenantName})");
            
            try {
                // Note: Database creation is handled automatically by stancl/tenancy 
                // when the tenant is created, but let's ensure it exists
                if (!$tenant->database()->manager()->databaseExists($tenant->database()->getName())) {
                    $this->command->info("   📝 Creating database for tenant: {$tenantCode}");
                    $tenant->createDatabase();
                } else {
                    $this->command->info("   📝 Database already exists for tenant: {$tenantCode}");
                }
                
                // Run tenant migrations
                $this->command->info("   🔄 Running migrations for tenant: {$tenantCode}");
                $tenant->run(function () {
                    Artisan::call('migrate', [
                        '--path' => 'database/migrations/tenant',
                        '--force' => true,
                    ]);
                });
                
                // Run tenant seeders
                $this->command->info("   🌱 Running seeders for tenant: {$tenantCode}");
                $tenant->run(function () {
                    Artisan::call('db:seed', [
                        '--class' => 'TenantDatabaseSeeder',
                        '--force' => true,
                    ]);
                });
                
                $this->command->info("   ✅ Completed setup for tenant: {$tenantCode}");
                
            } catch (\Exception $e) {
                $this->command->error("   ❌ Error setting up tenant {$tenantCode}: " . $e->getMessage());
                throw $e;
            }
        }
    }

    /**
     * Display summary of created tenants
     */
    private function displaySummary($tenants): void
    {
        $this->command->info('');
        $this->command->info('🎉 All tenants created and seeded successfully!');
        $this->command->info('');
        $this->command->info('📋 Summary of created tenants:');
        $this->command->info('');
        
        foreach ($tenants as $tenant) {
            $domains = $tenant->domains;
            $tenantCode = $tenant->tenant_code ?? "tenant{$tenant->id}";
            $tenantName = $tenant->name ?? "Tenant {$tenant->id}";
            $this->command->info("🏫 {$tenantName} (ID: {$tenant->id}, Code: {$tenantCode}):");
            $this->command->info("   🗄️  Database: {$tenant->database()->getName()}");
            
            foreach ($domains as $domain) {
                $type = str_contains($domain->domain, 'localhost') ? '(local testing)' : '(production)';
                $this->command->info("   🌐 {$domain->domain} {$type}");
            }
            $this->command->info('');
        }
        
        $this->command->info('💡 Next steps:');
        $this->command->info('   1. Configure your web server to point the domains to your Laravel app');
        $this->command->info('   2. Add local domains to your hosts file for testing:');
        $this->command->info('      127.0.0.1 academy1.localhost');
        $this->command->info('      127.0.0.1 academy2.localhost');
        $this->command->info('   3. Test access via: http://academy1.localhost or http://academy2.localhost');
        $this->command->info('');
        $this->command->info('🔧 Use php artisan tenants:list to see all tenants');
        $this->command->info('🗄️  Use php artisan tenants:migrate to run migrations for all tenants');
        $this->command->info('📊 Central database remains unchanged');
    }
}
