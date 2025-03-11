<?php

namespace Database\Factories\Tenant;

use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\CourseMaterial;
use App\Models\Tenant\Users\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CourseMaterialFactory extends Factory
{
    protected $model = CourseMaterial::class;

    public function definition()
    {
        $types = ['youtube', 'pdf', 'text'];
        
        return [
            'name' => $this->faker->sentence(4),
            'type' => $this->faker->randomElement($types),
            'description' => $this->faker->paragraph(),
            'text' => $this->faker->paragraphs(3, true),
            'duration_in_seconds' => $this->faker->numberBetween(300, 3600),
            'number_of_pages' => $this->faker->numberBetween(1, 50),
            'external_url' => $this->faker->url(),
            'material_id' => null, // Self-referential, can be set later if needed
            'user_id' => User::factory(),
            'course_id' => Course::factory(),
        ];
    }
    
    public function youtube()
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'youtube',
                'external_url' => 'https://youtube.com/watch?v=' . $this->faker->regexify('[A-Za-z0-9_-]{11}'),
                'duration_in_seconds' => $this->faker->numberBetween(300, 1800),
                'number_of_pages' => null,
            ];
        });
    }
    
    public function pdf()
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'pdf',
                'external_url' => null,
                'duration_in_seconds' => null,
                'number_of_pages' => $this->faker->numberBetween(1, 50),
            ];
        });
    }
    
    public function text()
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'text',
                'external_url' => null,
                'duration_in_seconds' => null,
                'number_of_pages' => null,
            ];
        });
    }
}