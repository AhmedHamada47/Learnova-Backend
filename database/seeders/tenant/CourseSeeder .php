<?php

namespace Database\Seeders\tenant;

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
            // Create some sample departments and levels if none exist
            return;
        }
        
        foreach ($departments as $department) {
            // For each department, create 1-3 courses per level
            foreach ($levels->where('educational_category_id', $department->educational_category_id) as $level) {
                $coursesCount = rand(1, 3);
                
                for ($i = 0; $i < $coursesCount; $i++) {
                    Course::create([
                        'name' => fake()->words(3, true) . ' ' . $department->name,
                        'code' => $department->code . '-' . fake()->numberBetween(100, 999),
                        'color' => '#' . dechex(rand(0x000000, 0xFFFFFF)),
                        'educational_level_id' => $level->id,
                        'educational_department_id' => $department->id,
                    ]);
                }
            }
        }
    }
}