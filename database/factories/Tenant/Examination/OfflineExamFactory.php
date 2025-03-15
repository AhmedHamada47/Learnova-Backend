<?php

namespace Database\Factories\Tenant\Examination;

use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\EducationLevel;
use App\Models\Tenant\Examination\ExamCategory;
use App\Models\Tenant\Examination\OfflineExam;
use App\Models\Tenant\Users\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Ramsey\Uuid\Uuid;

class OfflineExamFactory extends Factory
{
    protected $model = OfflineExam::class;

    public function definition(): array
    {
        return [
            'uuid' => Uuid::uuid4()->toString(),
            'name' => 'Offline Exam: ' . $this->faker->words(3, true),
            'description' => $this->faker->paragraph(),
            'total_marks' => $this->faker->randomElement([50, 60, 70, 80, 100, 120]),
            'education_level_id' => EducationLevel::factory(),
            'exam_category_id' => ExamCategory::factory(),
            'course_id' => Course::factory(),
            'creator_id' => User::factory(),
            'instructor_id' => User::factory(),
            'examine_at' => $this->faker->dateTimeBetween('-1 month', '+3 months'),
        ];
    }

    public function upcoming(): self
    {
        return $this->state(function (array $attributes) {
            return [
                'examine_at' => Carbon::now()->addDays(rand(1, 30)),
            ];
        });
    }

    public function past(): self
    {
        return $this->state(function (array $attributes) {
            return [
                'examine_at' => Carbon::now()->subDays(rand(1, 30)),
            ];
        });
    }

    public function today(): self
    {
        return $this->state(function (array $attributes) {
            return [
                'examine_at' => Carbon::today()->addHours(rand(9, 17)),
            ];
        });
    }
}
