<?php

namespace Database\Factories\Tenant\Education;

use App\Models\Tenant\Education\EducationCategory;
use App\Models\Tenant\Education\EducationLevel;
use Illuminate\Database\Eloquent\Factories\Factory;

class EducationLevelFactory extends Factory
{
    protected $model = EducationLevel::class;

    public function definition()
    {
        return [
            'name' => $this->faker->unique()->words(2, true),
            'code' => $this->faker->unique()->regexify('[A-Z]{2}[0-9]{1}'),
            'color' => $this->faker->hexColor(),
            'educational_category_id' => EducationCategory::factory(),
        ];
    }
}
