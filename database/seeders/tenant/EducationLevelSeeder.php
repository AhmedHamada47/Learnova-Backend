<?php

namespace database\seeders\tenant;

use App\Models\Tenant\Education\EducationCategory;
use App\Models\Tenant\Education\EducationLevel;
use Illuminate\Database\Seeder;

class EducationLevelSeeder extends Seeder
{
    public function run()
    {
        $categories = EducationCategory::all();

        foreach ($categories as $category) {
            $levels = [
                [
                    'name' => 'Beginner ' . $category->name,
                    'code' => substr($category->name, 0, 1) . 'B1',
                    'color' => '#' . dechex(rand(0x000000, 0xFFFFFF)),
                ],
                [
                    'name' => 'Intermediate ' . $category->name,
                    'code' => substr($category->name, 0, 1) . 'I2',
                    'color' => '#' . dechex(rand(0x000000, 0xFFFFFF)),
                ],
                [
                    'name' => 'Advanced ' . $category->name,
                    'code' => substr($category->name, 0, 1) . 'A3',
                    'color' => '#' . dechex(rand(0x000000, 0xFFFFFF)),
                ],
            ];

            foreach ($levels as $level) {
                EducationLevel::factory()
                    ->forCategory($category)
                    ->create([
                        'name' => $level['name'],
                        'code' => $level['code'],
                        'color' => $level['color'],
                    ]);
            }
        }
    }
}