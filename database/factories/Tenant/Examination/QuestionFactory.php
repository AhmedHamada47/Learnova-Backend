<?php

namespace Database\Factories\Tenant\Examination;

use App\Models\Tenant\Education\CourseIdea;
use App\Models\Tenant\Users\User;
use Database\Seeders\tenant\Examination\QuestionSeeder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Ramsey\Uuid\Uuid;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<QuestionSeeder>
 */
class QuestionFactory extends Factory
{
    protected $model = QuestionSeeder::class;

    public function definition(): array
    {
        return [
            'id' => Uuid::uuid4()->toString(),
            'name' => $this->faker->sentence(4),
            'hardness' => $this->faker->randomElement(['1', '2', '3']),
            'course_idea_id' => CourseIdea::factory(),
            'explanation_text' => $this->faker->paragraph(),
            'user_id' => User::factory(),
            'text' => $this->faker->paragraph(),
            'type' => $this->faker->randomElement(['multiple_choice', 'true_false', 'key_word_essay']),
            'extra_info' => null,
        ];
    }

    public function multipleChoice(): self
    {
        return $this->state(['type' => 'multiple_choice']);
    }

    public function trueFalse(): self
    {
        return $this->state(['type' => 'true_false']);
    }

    public function shortAnswer(): self
    {
        return $this->state(['type' => 'short_answer']);
    }

    public function essay(): self
    {
        return $this->state(['type' => 'essay']);
    }

    public function withHardness(string $hardness): self
    {
        return $this->state(['hardness' => $hardness]);
    }
}
