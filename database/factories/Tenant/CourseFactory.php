<?php

namespace database\factories\Tenant;

use App\Models\Tenant\Education\EducationCategory;
use App\Models\Tenant\Education\EducationDepartment;
use App\Models\Tenant\Education\EducationLevel;
use App\Models\Tenant\Education\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

class CourseFactory extends Factory
{
    protected $model = Course::class;

    public function definition()
    {
        return [
            'name' => $this->faker->sentence(3),
            'code' => $this->faker->unique()->regexify('[A-Z]{3}[0-9]{3}'),
            'color' => $this->faker->hexColor(),
            'educational_level_id' => EducationLevel::factory(),
            'educational_department_id' => EducationDepartment::factory(),
        ];
    }
}