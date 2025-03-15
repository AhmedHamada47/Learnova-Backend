<?php

namespace Database\Factories\Tenant\Examination;
use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\EducationLevel;
use App\Models\Tenant\Examination\ExamCategory;
use App\Models\Tenant\Examination\OnlineExam;
use App\Models\Tenant\Users\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Ramsey\Uuid\Uuid;

class OnlineExamFactory extends Factory
{
    protected $model = OnlineExam::class;

    public function definition(): array
    {
        $startAt = $this->faker->dateTimeBetween('-6 months', '+2 months');
        $endAt = Carbon::instance($startAt)->addDays(rand(7, 30));

        return [
            'uuid' => Uuid::uuid4()->toString(),
            'name' => 'Exam: ' . $this->faker->words(3, true),
            'description' => $this->faker->paragraph(),
            'allowed_chances' => $this->faker->numberBetween(1, 3),
            'duration_in_seconds' => $this->faker->randomElement([1800, 2700, 3600, 5400, 7200]), // 30, 45, 60, 90, 120 minutes
            'min_percentage' => $this->faker->randomElement([50, 60, 70, 75, 80, 90]),
            'is_published' => $this->faker->boolean(80), // 80% chance of being published
            'show_student_answers_after_finish' => $this->faker->boolean(70),
            'show_correct_answers_after_finish' => $this->faker->boolean(50),
            'show_correct_answers_directly' => $this->faker->boolean(30),
            'show_explanation' => $this->faker->boolean(60),
            'question_number' => $this->faker->numberBetween(10, 50),
            'random_questions' => $this->faker->boolean(50),
            'education_level_id' => EducationLevel::factory(),
            'exam_category_id' => ExamCategory::factory(),
            'course_id' => Course::factory(),
            'user_id' => User::factory(),
            'start_at' => $startAt,
            'end_at' => $endAt,
        ];
    }

    public function published(): self
    {
        return $this->state(function (array $attributes) {
            return [
                'is_published' => true,
            ];
        });
    }

    public function unpublished(): self
    {
        return $this->state(function (array $attributes) {
            return [
                'is_published' => false,
            ];
        });
    }

    public function withRandomQuestions(): self
    {
        return $this->state(function (array $attributes) {
            return [
                'random_questions' => true,
            ];
        });
    }

    public function withStaticQuestions(): self
    {
        return $this->state(function (array $attributes) {
            return [
                'random_questions' => false,
            ];
        });
    }

    public function current(): self
    {
        return $this->state(function (array $attributes) {
            return [
                'start_at' => Carbon::now()->subDays(5),
                'end_at' => Carbon::now()->addDays(10),
                'is_published' => true,
            ];
        });
    }

    public function past(): self
    {
        return $this->state(function (array $attributes) {
            return [
                'start_at' => Carbon::now()->subMonths(2),
                'end_at' => Carbon::now()->subMonths(1),
            ];
        });
    }

    public function future(): self
    {
        return $this->state(function (array $attributes) {
            return [
                'start_at' => Carbon::now()->addMonths(1),
                'end_at' => Carbon::now()->addMonths(2),
            ];
        });
    }
}
