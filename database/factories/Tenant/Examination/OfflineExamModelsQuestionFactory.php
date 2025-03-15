<?php

namespace Database\Factories\Tenant\Examination;

use App\Models\Tenant\Examination\OfflineExamModel;
use App\Models\Tenant\Examination\OfflineExamModelsQuestion;
use App\Models\Tenant\Examination\Question;
use App\Models\Tenant\Users\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Ramsey\Uuid\Uuid;

class OfflineExamModelsQuestionFactory extends Factory
{
    protected $model = OfflineExamModelsQuestion::class;

    public function definition(): array
    {
        return [
            'uuid' => Uuid::uuid4()->toString(),
            'offline_exam_models_id' => OfflineExamModel::factory(),
            'max_mark' => $this->faker->numberBetween(1, 10),
            'creator_id' => User::factory(),
            'question_id' => Question::factory(),
        ];
    }
}
