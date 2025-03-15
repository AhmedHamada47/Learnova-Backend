<?php

namespace Database\Factories\Tenant\Examination;

use App\Models\Tenant\Examination\OfflineExam;
use App\Models\Tenant\Examination\OfflineExamModel;
use Illuminate\Database\Eloquent\Factories\Factory;
use Ramsey\Uuid\Uuid;

class OfflineExamModelFactory extends Factory
{
    protected $model = OfflineExamModel::class;

    public function definition(): array
    {
        return [
            'uuid' => Uuid::uuid4()->toString(),
            'model_code' => strtoupper($this->faker->randomLetter() . $this->faker->randomNumber(2)),
            'offline_exam_id' => OfflineExam::factory(),
        ];
    }
}
