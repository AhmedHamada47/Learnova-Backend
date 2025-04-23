<?php

namespace Database\Seeders\Tenant;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BranchesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('branches')->insert([
            [
                'name' => 'Main Branch',
                'address' => '123 Main Street',
                'phone' => '+1234567890',
                'link' => 'https://goo.gl/maps/example1',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Downtown Branch',
                'address' => '456 Downtown Avenue',
                'phone' => '+1987654321',
                'link' => 'https://goo.gl/maps/example2',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
