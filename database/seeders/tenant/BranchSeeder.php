<?php

namespace Database\Seeders\Tenant;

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
                'name' => 'الفرع الرئيسي',
                'address' => 'شارع التحرير، القاهرة، مصر',
                'phone' => '0223456789',
                'link' => 'https://maps.google.com/?q=30.0444,31.2357',
            ],
            [
                'name' => 'فرع المعادي',
                'address' => 'شارع 9، المعادي، القاهرة، مصر',
                'phone' => '0225678901',
                'link' => 'https://maps.google.com/?q=29.9602,31.2569',
            ],
            [
                'name' => 'فرع مدينة نصر',
                'address' => 'شارع عباس العقاد، مدينة نصر، القاهرة، مصر',
                'phone' => '0224567890',
                'link' => 'https://maps.google.com/?q=30.0566,31.3301',
            ],
            [
                'name' => 'فرع الإسكندرية',
                'address' => 'طريق الكورنيش، الإسكندرية، مصر',
                'phone' => '0345678901',
                'link' => 'https://maps.google.com/?q=31.2001,29.9187',
            ],
            [
                'name' => 'فرع الجيزة',
                'address' => 'شارع الهرم، الجيزة، مصر',
                'phone' => '0235678901',
                'link' => 'https://maps.google.com/?q=29.9773,31.1325',
            ],
        ];
        
        foreach ($branches as $branch) {
            Branch::create($branch);
        }
    }
}
