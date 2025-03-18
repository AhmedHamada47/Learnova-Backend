<?php

namespace database\factories\Tenant\Education;


use App\Models\Tenant\Education\EducationCategory;
use App\Models\Tenant\Education\EducationDepartment;
use App\Models\Tenant\Education\EducationLevel;
use App\Models\Tenant\Education\Course;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CourseFactory extends Factory
{
    protected $model = Course::class;

    public function definition()
    {
        return [
            'id' => Str::uuid(),
            'name' => $this->faker->sentence(3),
            'code' => $this->faker->unique()->regexify('[A-Z]{3}[0-9]{3}'),
            'color' => $this->faker->hexColor(),
            'educational_level_id' => EducationLevel::factory(),
            'educational_department_id' => EducationDepartment::factory(),
        ];
    }
    
    /**
     * State for course with specific department and level
     */
    public function forDepartmentAndLevel($departmentId, $levelId)
    {
        return $this->state(function (array $attributes) use ($departmentId, $levelId) {
            return [
                'educational_department_id' => $departmentId,
                'educational_level_id' => $levelId,
            ];
        });
    }
}