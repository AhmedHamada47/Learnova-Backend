<?php

namespace Database\Seeders\Tenant;

use App\Models\Tenant\Education\EducationCategory;
use Illuminate\Database\Seeder;

class EducationCategorySeeder extends Seeder
{
    public function run()
    {
        $categories = [
            'Science',
            'Engineering',
            'Arts and Humanities',
            'Business',
            'Medicine',
            'Law',
        ];

        foreach ($categories as $category) {
            EducationCategory::create([
                'name' => $category,
            ]);
        }
    }
}
