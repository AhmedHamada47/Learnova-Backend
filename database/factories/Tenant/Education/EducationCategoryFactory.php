<?php

namespace database\factories\Tenant\Education;

use App\Models\Tenant\Education\EducationCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class EducationCategoryFactory extends Factory
{
    protected $model = EducationCategory::class;

    public function definition()
    {
        return [
            'id' => Str::uuid(),
            'name' => $this->faker->unique()->words(2, true),
        ];
    }
}