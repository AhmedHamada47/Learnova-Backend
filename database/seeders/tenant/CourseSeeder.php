<?php

namespace database\seeders\tenant;

use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\EducationDepartment;
use App\Models\Tenant\Education\EducationLevel;
use Illuminate\Database\Seeder;

class CourseSeeder extends Seeder
{
    public function run()
    {
        $departments = EducationDepartment::all();
        $levels = EducationLevel::all();
        
        if ($departments->isEmpty() || $levels->isEmpty()) {
            return;
        }
        
        foreach ($departments as $department) {
            // For each department, create 1-3 courses per level
            foreach ($levels->where('educational_category_id', $department->educational_category_id) as $level) {
                $coursesCount = rand(1, 3);
                
                // Use factory to create multiple courses
                Course::factory()
                    ->count($coursesCount)
                    ->forDepartmentAndLevel($department->id, $level->id)
                    ->create();
            }
        }
    }
}