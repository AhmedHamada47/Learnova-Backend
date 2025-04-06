<?php

namespace Database\Factories\Tenant\Examination;

use App\Models\Tenant\Examination\Choice;
use App\Models\Tenant\Examination\Question;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ChoiceFactory extends Factory
{
    protected $model = Choice::class;

    public function definition(): array
    {
        return [
            'text' => $this->faker->sentence(3), // 3-word sentence
            'is_correct' => $this->faker->boolean(25), // 25% chance of being correct
            'question_id' => Question::factory(),
            'order' => $this->faker->numberBetween(1, 4),
        ];
    }
}
