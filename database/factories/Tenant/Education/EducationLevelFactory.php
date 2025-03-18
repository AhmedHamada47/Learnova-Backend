<?php

namespace database\factories\Tenant\Education;

use App\Models\Tenant\Education\EducationCategory;
use App\Models\Tenant\Education\EducationLevel;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class EducationLevelFactory extends Factory
{
    protected $model = EducationLevel::class;

    public function definition()
    {
        return [
            'id' => Str::uuid(),
            'name' => $this->faker->unique()->words(2, true),
            'code' => $this->faker->unique()->regexify('[A-Z]{2}[0-9]{1}'),
            'color' => $this->faker->hexColor(),
            'educational_category_id' => EducationCategory::factory(),
        ];
    }
    
    /**
     * Configure the level for a specific category
     */
    public function forCategory(EducationCategory $category)
    {
        return $this->state(function (array $attributes) use ($category) {
            return [
                'educational_category_id' => $category->id,
            ];
        });
    }
}