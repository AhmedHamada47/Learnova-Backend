<?php

namespace Database\Seeders\Tenant\Examination;

use App\Models\Tenant\Examination\Question;
use App\Models\Tenant\Examination\StaticQuestion;
use Illuminate\Database\Seeder;
use Ramsey\Uuid\Uuid;

class StaticQuestionSeeder extends Seeder
{
    public function run(): void
    {
        // Get all questions
        $questions = Question::all();

        if ($questions->isEmpty()) {
            $this->command->info('No questions found. Run the QuestionSeeder first.');
            return;
        }

        // Create static questions for a subset of questions
        $count = min(50, $questions->count());
        $selectedQuestions = $questions->random($count);

        $this->command->info("Creating {$count} static questions...");

        foreach ($selectedQuestions as $question) {
            StaticQuestion::create([
                'uuid' => Uuid::uuid4()->toString(),
                'question_id' => $question->uuid,
                'question_mark' => fake()->randomFloat(1, 0.5, 5),
            ]);
        }

        $this->command->info('Static questions seeded successfully.');
    }
}
