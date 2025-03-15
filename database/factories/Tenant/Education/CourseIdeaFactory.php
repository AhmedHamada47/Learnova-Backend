<?php

namespace Database\Factories\Tenant\Education;

use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\CourseIdea;
use App\Models\Tenant\Education\CourseMaterial;
use App\Models\Tenant\Education\EducationSemester;
use App\Models\Tenant\Users\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CourseIdeaFactory extends Factory
{
    protected $model = CourseIdea::class;

    public function definition()
    {
        return [
            'name' => $this->faker->sentence(3),
            'order' => $this->faker->numberBetween(1, 100),
            'material_id' => CourseMaterial::factory(),
            'user_id' => User::factory(),
            'explained_at' => $this->faker->dateTimeBetween('-1 year', 'now'),
            'explained_by' => User::factory(),
            'explained_in_semester_id' => EducationSemester::factory(),
            'course_id' => Course::factory(),
        ];
    }

    public function notYetExplained()
    {
        return $this->state(function (array $attributes) {
            return [
                'explained_at' => null,
                'explained_by' => null,
                'explained_in_semester_id' => null,
            ];
        });
    }
}
