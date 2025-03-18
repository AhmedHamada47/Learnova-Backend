<?php

namespace database\factories\Tenant\Education;

use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\CourseMaterial;
use App\Models\Tenant\Users\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CourseMaterialFactory extends Factory
{
    protected $model = CourseMaterial::class;

    public function definition()
    {
        return [
            'id' => Str::uuid(),
            'name' => $this->faker->sentence(4),
            'type' => $this->faker->randomElement(['youtube', 'pdf', 'text']),
            'description' => $this->faker->paragraph(),
            'text' => null,
            'duration_in_seconds' => null,
            'number_of_pages' => null,
            'external_url' => null,
            'material_id' => null,
            'user_id' => User::factory(),
            'course_id' => Course::factory(),
        ];
    }
    
    /**
     * Configure material as YouTube video
     */
    public function youtube()
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'youtube',
                'external_url' => 'https://youtube.com/watch?v=' . $this->faker->regexify('[A-Za-z0-9_-]{11}'),
                'duration_in_seconds' => $this->faker->numberBetween(300, 3600),
                'number_of_pages' => null,
                'text' => null,
            ];
        });
    }
    
    /**
     * Configure material as PDF document
     */
    public function pdf()
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'pdf',
                'external_url' => null,
                'duration_in_seconds' => null,
                'number_of_pages' => $this->faker->numberBetween(1, 50),
                'text' => null,
            ];
        });
    }
    
    /**
     * Configure material as text content
     */
    public function text()
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'text',
                'external_url' => null,
                'duration_in_seconds' => null,
                'number_of_pages' => null,
                'text' => $this->faker->paragraphs(rand(3, 8), true),
            ];
        });
    }
    
    /**
     * Set the course for this material
     */
    public function forCourse(Course $course)
    {
        return $this->state(function (array $attributes) use ($course) {
            return [
                'course_id' => $course->id,
            ];
        });
    }
    
    /**
     * Set the parent material
     */
    public function withParent(CourseMaterial $parent)
    {
        return $this->state(function (array $attributes) use ($parent) {
            return [
                'material_id' => $parent->id,
                'course_id' => $parent->course_id, // Ensure consistent course
            ];
        });
    }
}