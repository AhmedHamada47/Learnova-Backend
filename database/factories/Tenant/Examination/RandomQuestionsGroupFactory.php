<?php

namespace Database\Factories\Tenant\Examination;

use App\Models\Tenant\Education\CourseIdea;
use App\Models\Tenant\Examination\RandomQuestionsGroup;
use Illuminate\Database\Eloquent\Factories\Factory;
use Ramsey\Uuid\Uuid;

class RandomQuestionsGroupFactory extends Factory
{
    protected $model = RandomQuestionsGroup::class;

    public function definition(): array
    {
        return [
            'uuid' => Uuid::uuid4()->toString(),
            'question_count' => $this->faker->numberBetween(3, 10),
            'hardness_level' => $this->faker->numberBetween(1, 5),
            'question_mark' => $this->faker->randomFloat(1, 1, 5),
            'course_idea_id' => CourseIdea::factory(),
        ];
    }

    public function easyQuestions(): self
    {
        return $this->state(function (array $attributes) {
            return [
                'hardness_level' => 1,
            ];
        });
    }

    public function mediumQuestions(): self
    {
        return $this->state(function (array $attributes) {
            return [
                'hardness_level' => 3,
            ];
        });
    }

    public function hardQuestions(): self
    {
        return $this->state(function (array $attributes) {
            return [
                'hardness_level' => 5,
            ];
        });
    }
}
