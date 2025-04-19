<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RunTenantMigration extends Command
{
    protected $signature = 'tenant:run-migration {--table= : The table to create}';
    protected $description = 'Run a specific migration for tenants';

    public function handle()
    {
        $table = $this->option('table');
        
        if (!$table) {
            $this->error('Please specify a table name using --table option');
            return 1;
        }
        
        $this->info("Creating table '{$table}' if it doesn't exist...");
        
        if ($table === 'branches') {
            if (!Schema::hasTable('branches')) {
                DB::statement('
                    CREATE TABLE IF NOT EXISTS branches (
                        id SERIAL PRIMARY KEY,
                        name VARCHAR(255) NOT NULL,
                        address TEXT NULL,
                        phone VARCHAR(255) NULL,
                        link VARCHAR(255) NULL,
                        created_at TIMESTAMP NULL,
                        updated_at TIMESTAMP NULL
                    );
                ');
                $this->info("Table 'branches' created successfully!");
                
                // Insert some sample data
                DB::table('branches')->insert([
                    [
                        'name' => 'Main Branch',
                        'address' => '123 Main Street',
                        'phone' => '+1234567890',
                        'link' => 'https://maps.example.com/1',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'name' => 'Downtown Branch',
                        'address' => '456 Downtown Avenue',
                        'phone' => '+1987654321',
                        'link' => 'https://maps.example.com/2',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                ]);
                $this->info("Sample data added to 'branches' table!");
            } else {
                $this->info("Table 'branches' already exists.");
            }
        } else {
            $this->error("Migration for table '{$table}' not implemented in this command.");
            return 1;
        }
        
        return 0;
    }
}
