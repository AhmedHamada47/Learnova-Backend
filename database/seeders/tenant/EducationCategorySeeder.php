<?php

namespace Database\Seeders\tenant;

use App\Models\Tenant\Education\EducationCategory;
use Illuminate\Database\Seeder;

class EducationCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            'التعليم الأساسي',
            'التعليم الثانوي',
            'التعليم الجامعي',
            'الدراسات العليا',
            'التعليم الفني',
            'التعليم الديني',
        ];

        foreach ($categories as $category) {
            EducationCategory::create([
                'name' => $category,
            ]);
        }
    }
}
