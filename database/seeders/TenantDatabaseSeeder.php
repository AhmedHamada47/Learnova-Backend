<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class TenantDatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call([
            // Other seeders...
            Tenant\EducationSeeder::class,
        ]);
    }
}

