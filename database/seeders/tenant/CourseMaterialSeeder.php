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
        $users = User::all();
        
        if ($courses->isEmpty()) {
            return;
        }
        
        if ($users->isEmpty()) {
            $users = User::factory(3)->create();
        }
        
        foreach ($courses as $course) {
            // Create YouTube materials
            for ($i = 0; $i < rand(1, 3); $i++) {
                CourseMaterial::create([
                    'name' => 'Video: ' . fake()->sentence(4),
                    'type' => 'youtube',
                    'description' => fake()->paragraph(),
                    'text' => null,
                    'duration_in_seconds' => fake()->numberBetween(300, 3600),
                    'number_of_pages' => null,
                    'external_url' => 'https://youtube.com/watch?v=' . fake()->regexify('[A-Za-z0-9_-]{11}'),
                    'user_id' => $users->random()->id,
                    'course_id' => $course->id,
                ]);
            }
            
            // Create PDF materials
            for ($i = 0; $i < rand(1, 5); $i++) {
                CourseMaterial::create([
                    'name' => 'PDF: ' . fake()->sentence(4),
                    'type' => 'pdf',
                    'description' => fake()->paragraph(),
                    'text' => null,
                    'duration_in_seconds' => null,
                    'number_of_pages' => fake()->numberBetween(1, 50),
                    'external_url' => null,
                    'user_id' => $users->random()->id,
                    'course_id' => $course->id,
                ]);
            }
            
            // Create text materials
            for ($i = 0; $i < rand(1, 3); $i++) {
                CourseMaterial::create([
                    'name' => 'Text: ' . fake()->sentence(4),
                    'type' => 'text',
                    'description' => fake()->paragraph(),
                    'text' => fake()->paragraphs(rand(3, 8), true),
                    'duration_in_seconds' => null,
                    'number_of_pages' => null,
                    'external_url' => null,
                    'user_id' => $users->random()->id,
                    'course_id' => $course->id,
                ]);
            }
        }
    }
}