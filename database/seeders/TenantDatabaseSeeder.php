<?php

namespace database\seeders;

use Illuminate\Database\Seeder;

class TenantDatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call([
            // Other seeders...
            tenant\EducationSeeder::class,
        ]);
    }
}

