<?php

namespace Database\Factories\Tenant;

use App\Models\Tenant\Education\EducationCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

class EducationCategoryFactory extends Factory
{
    protected $model = EducationCategory::class;

    public function definition()
    {
        return [
            'name' => $this->faker->unique()->words(2, true),
        ];
    }
}