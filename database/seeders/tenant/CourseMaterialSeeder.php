<?php

namespace database\seeders\tenant;

use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\CourseMaterial;
use App\Models\Tenant\Users\User;
use Illuminate\Database\Seeder;

class CourseMaterialSeeder extends Seeder
{
    public function run()
    {
        $courses = Course::all();
        
        if ($courses->isEmpty()) {
            return;
        }
        
        foreach ($courses as $course) {
            // Create YouTube materials
            CourseMaterial::factory()
                ->count(rand(1, 3))
                ->youtube()
                ->forCourse($course)
                ->create();
            
            // Create PDF materials
            CourseMaterial::factory()
                ->count(rand(2, 5))
                ->pdf()
                ->forCourse($course)
                ->create();
            
            // Create text materials
            CourseMaterial::factory()
                ->count(rand(1, 3))
                ->text()
                ->forCourse($course)
                ->create();
                
            // Add some parent-child relationships
            // Get existing materials for this course
            $parentMaterials = CourseMaterial::where('course_id', $course->id)
                ->inRandomOrder()
                ->take(2)
                ->get();
            
            // For each potential parent, create 1-2 child materials
            foreach ($parentMaterials as $parent) {
                CourseMaterial::factory()
                    ->count(rand(1, 2))
                    ->withParent($parent)
                    ->create();
            }
        }
    }
}