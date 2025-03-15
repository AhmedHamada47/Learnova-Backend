<?php

namespace Database\Factories\Tenant\Examination;

use App\Models\Tenant\Examination\Question;
use App\Models\Tenant\Examination\StaticQuestion;
use Illuminate\Database\Eloquent\Factories\Factory;
use Ramsey\Uuid\Uuid;

class StaticQuestionFactory extends Factory
{
    protected $model = StaticQuestion::class;

    public function definition(): array
    {
        return [
            'uuid' => Uuid::uuid4()->toString(),
            'question_id' => Question::factory(),
            'question_mark' => $this->faker->randomFloat(1, 0.5, 5),
        ];
    }
}
