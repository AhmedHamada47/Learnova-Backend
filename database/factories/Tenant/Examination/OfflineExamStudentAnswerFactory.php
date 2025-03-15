<?php

namespace Database\Factories\Tenant\Examination;

use App\Models\Tenant\Examination\OfflineExamModel;
use App\Models\Tenant\Examination\OfflineExamStudentAnswer;
use App\Models\Tenant\Users\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Ramsey\Uuid\Uuid;

class OfflineExamStudentAnswerFactory extends Factory
{
    protected $model = OfflineExamStudentAnswer::class;

    public function definition(): array
    {
        return [
            'uuid' => Uuid::uuid4()->toString(),
            'student_awarded_mark' => $this->faker->numberBetween(0, 10),
            'user_id' => User::factory(),
            'offline_exam_model_id' => OfflineExamModel::factory(),
        ];
    }

    public function perfect(): self
    {
        return $this->state(function (array $attributes) {
            return [
                'student_awarded_mark' => 10,
            ];
        });
    }

    public function failed(): self
    {
        return $this->state(function (array $attributes) {
            return [
                'student_awarded_mark' => $this->faker->numberBetween(0, 3),
            ];
        });
    }
}
