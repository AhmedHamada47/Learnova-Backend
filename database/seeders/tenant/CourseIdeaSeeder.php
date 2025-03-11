<?php

namespace database\seeders\tenant;

use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\CourseIdea;
use App\Models\Tenant\Education\CourseMaterial;
use App\Models\Tenant\Education\EducationSemester;
use App\Models\Tenant\Users\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class CourseIdeaSeeder extends Seeder
{
    public function run()
    {
        $courses = Course::all();
        $users = User::all();
        $activeSemester = EducationSemester::where('active', true)->first();
        $materials = CourseMaterial::all();
        
        if ($courses->isEmpty() || $materials->isEmpty()) {
            return;
        }
        
        if ($users->isEmpty()) {
            $users = User::factory(3)->create();
        }
        
        foreach ($courses as $course) {
            $courseSpecificMaterials = $materials->where('course_id', $course->id);
            
            if ($courseSpecificMaterials->isEmpty()) {
                continue;
            }
            
            $order = 1;
            
            // Create some explained ideas
            for ($i = 0; $i < rand(3, 8); $i++) {
                CourseIdea::create([
                    'name' => fake()->sentence(4),
                    'order' => $order++,
                    'material_id' => $courseSpecificMaterials->random()->id,
                    'user_id' => $users->random()->id,
                    'explained_at' => Carbon::now()->subDays(rand(1, 180)),
                    'explained_by' => $users->random()->id,
                    'explained_in_semester_id' => EducationSemester::inRandomOrder()->first()->id,
                    'course_id' => $course->id,
                ]);
            }
            
            // Create some not yet explained ideas
            for ($i = 0; $i < rand(1, 5); $i++) {
                CourseIdea::create([
                    'name' => fake()->sentence(4),
                    'order' => $order++,
                    'material_id' => $courseSpecificMaterials->random()->id,
                    'user_id' => $users->random()->id,
                    'explained_at' => null,
                    'explained_by' => null,
                    'explained_in_semester_id' => null,
                    'course_id' => $course->id,
                ]);
            }
        }
    }
}