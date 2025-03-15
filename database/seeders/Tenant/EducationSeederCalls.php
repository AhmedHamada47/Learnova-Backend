<?php

namespace Database\Seeders\Tenant;

use Illuminate\Database\Seeder;

class EducationSeeder extends Seeder
{
    public function run()
    {
        $this->call([
            Education\EducationCategorySeeder::class,
            Education\EducationLevelSeeder::class,
            Education\EducationDepartmentSeeder::class,
            Education\EducationSemesterSeeder::class,
            Education\CourseSeeder::class,
            Education\CourseMaterialSeeder::class,
            Education\CourseIdeaSeeder::class,
        ]);
    }
}
