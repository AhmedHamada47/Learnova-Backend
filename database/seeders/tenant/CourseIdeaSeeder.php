<?php

namespace database\seeders\tenant;

use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\CourseIdea;
use App\Models\Tenant\Education\CourseMaterial;
use App\Models\Tenant\Users\User;
use Illuminate\Database\Seeder;

class CourseIdeaSeeder extends Seeder
{
    public function run()
    {
        $courses = Course::all();
        
        if ($courses->isEmpty()) {
            return;
        }
        
        foreach ($courses as $course) {
            $materials = CourseMaterial::where('course_id', $course->id)->get();
            
            if ($materials->isEmpty()) {
                continue;
            }
            
            // For each material, create some explained and non-explained ideas
            foreach ($materials as $index => $material) {
                // Create explained ideas (1-3 per material)
                CourseIdea::factory()
                    ->count(rand(1, 3))
                    ->explained()
                    ->create([
                        'course_id' => $course->id,
                        'material_id' => $material->id,
                        'order' => ($index + 1) * 10
                    ]);
                
                // 30% chance to create non-explained ideas for this material
                if (rand(1, 100) <= 30) {
                    CourseIdea::factory()
                        ->count(rand(1, 2))
                        ->notExplained()
                        ->create([
                            'course_id' => $course->id,
                            'material_id' => $material->id,
                            'order' => ($index + 1) * 100
                        ]);
                }
            }
        }
    }
}