<?php



namespace database\factories\Tenant\Education;

use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\CourseIdea;
use App\Models\Tenant\Education\CourseMaterial;
use App\Models\Tenant\Education\EducationSemester;
use App\Models\Tenant\Users\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CourseIdeaFactory extends Factory
{
    protected $model = CourseIdea::class;

    public function definition()
    {
        return [
            'id' => Str::uuid(),
            'name' => $this->faker->sentence(3),
            'order' => $this->faker->numberBetween(1, 100),
            'material_id' => CourseMaterial::factory(),
            'user_id' => User::factory(),
            'course_id' => Course::factory(),
        ];
    }
    
    public function explained()
    {
        return $this->state(function (array $attributes) {
            return [
                'explained_at' => $this->faker->dateTimeBetween('-1 year', 'now'),
                'explained_by' => User::factory(),
                'explained_in_semester_id' => EducationSemester::factory(),
            ];
        });
    }
    
    public function notExplained()
    {
        return $this->state(function (array $attributes) {
            return [
                'explained_at' => null,
                'explained_by' => null,
                'explained_in_semester_id' => null,
            ];
        });
    }
    
    public function forCourse(Course $course)
    {
        return $this->state(function (array $attributes) use ($course) {
            return [
                'course_id' => $course->id,
            ];
        });
    }

    public function forMaterial(CourseMaterial $material)
    {
        return $this->state(function (array $attributes) use ($material) {
            return [
                'material_id' => $material->id,
            ];
        });
    }
}