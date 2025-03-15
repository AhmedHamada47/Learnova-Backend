<?php

namespace Database\Factories\Tenant\Examination;
use App\Models\Tenant\Education\EducationSemester;
use App\Models\Tenant\Examination\OnlineExam;
use App\Models\Tenant\Examination\OnlinePassedExam;
use App\Models\Tenant\Users\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Ramsey\Uuid\Uuid;

class OnlinePassedExamFactory extends Factory
{
    protected $model = OnlinePassedExam::class;

    public function definition(): array
    {
        $startAt = $this->faker->dateTimeBetween('-3 months', 'now');
        $durationInSeconds = $this->faker->numberBetween(600, 3600); // 10-60 minutes
        $endAt = Carbon::instance($startAt)->addSeconds($durationInSeconds);

        return [
            'uuid' => Uuid::uuid4()->toString(),
            'current_student_chance' => $this->faker->numberBetween(1, 3),
            'student_total_chance' => 3,
            'student_percentage' => $this->faker->numberBetween(0, 100),
            'is_finished' => $this->faker->boolean(90), // 90% chance of being finished
            'is_answers_available' => $this->faker->boolean(70),
            'user_id' => User::factory(),
            'online_exam_id' => OnlineExam::factory(),
            'semester_id' => EducationSemester::factory(),
            'start_at' => $startAt,
            'end_at' => $endAt,
        ];
    }

    public function finished(): self
    {
        return $this->state(function (array $attributes) {
            return [
                'is_finished' => true,
                'end_at' => Carbon::instance($attributes['start_at'])->addMinutes(rand(10, 90)),
            ];
        });
    }

    public function inProgress(): self
    {
        return $this->state(function (array $attributes) {
            return [
                'is_finished' => false,
                'end_at' => null,
                'start_at' => Carbon::now()->subMinutes(rand(5, 20)),
            ];
        });
    }

    public function passed(): self
    {
        return $this->state(function (array $attributes) {
            return [
                'is_finished' => true,
                'student_percentage' => $this->faker->numberBetween(60, 100),
            ];
        });
    }

    public function failed(): self
    {
        return $this->state(function (array $attributes) {
            return [
                'is_finished' => true,
                'student_percentage' => $this->faker->numberBetween(0, 59),
            ];
        });
    }
}
