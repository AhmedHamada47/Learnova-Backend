<?php

namespace database\seeders;

use Illuminate\Database\Seeder;

class TenantDatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call([
            \Database\Seeders\tenant\UsersSeeder::class,

            // Academic structure
            \Database\Seeders\tenant\EducationCategorySeeder::class,
            \Database\Seeders\tenant\EducationDepartmentSeeder::class,
            \Database\Seeders\tenant\EducationLevelSeeder::class,
            \Database\Seeders\tenant\EducationSemesterSeeder::class,
            \Database\Seeders\tenant\CourseSeeder::class,
            \Database\Seeders\tenant\CourseIdeaSeeder::class,
            \Database\Seeders\tenant\CourseMaterialSeeder::class,
            \Database\Seeders\tenant\TeacherCourseSeeder::class,
            \Database\Seeders\tenant\StudentCourseEnrollmentSeeder::class,

            // Academic facilities
            \Database\Seeders\tenant\BranchSeeder::class,
            \Database\Seeders\tenant\ClassroomSeeder::class,

            // Examination system
            \Database\Seeders\tenant\ExamCategorySeeder::class,
            \Database\Seeders\tenant\ExaminationSeeder::class,

            // Other seeders that might exist
            // tenant\EducationSeeder::class,
        ]);
    }
}
