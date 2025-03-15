<?php

namespace Database\Factories\Tenant\Education;

use App\Models\Tenant\Education\EducationCategory;
use App\Models\Tenant\Education\EducationDepartment;
use App\Models\Tenant\Users\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class EducationDepartmentFactory extends Factory
{
    protected $model = EducationDepartment::class;

    public function definition()
    {
        return [
            'name' => $this->faker->unique()->words(3, true),
            'educational_category_id' => EducationCategory::factory(),
            'code' => $this->faker->unique()->regexify('[A-Z]{3}'),
            'color' => $this->faker->hexColor(),
            'moderator_id' => User::factory(),
        ];
    }
}
