<?php

namespace Database\Seeders\tenant\Academic;

use App\Models\Tenant\Academic\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $branches = [
            [
                'name' => 'Main Branch',
                'address' => '123 Main Street, City Center',
                'phone' => '+1-555-123-4567',
                'link' => 'https://maps.example.com/main-branch',
            ],
            [
                'name' => 'North Branch',
                'address' => '456 North Avenue, North District',
                'phone' => '+1-555-456-7890',
                'link' => 'https://maps.example.com/north-branch',
            ],
            [
                'name' => 'South Branch',
                'address' => '789 South Boulevard, South District',
                'phone' => '+1-555-789-0123',
                'link' => 'https://maps.example.com/south-branch',
            ],
        ];

        foreach ($branches as $branch) {
            Branch::factory()->create($branch);
        }

        // Create some additional random branches
        Branch::factory()->count(3)->create();
    }
}
