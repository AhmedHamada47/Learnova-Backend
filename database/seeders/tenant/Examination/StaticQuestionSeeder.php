<?php

namespace Database\Seeders\tenant\Examination;

use App\Models\Tenant\Examination\Question;
use App\Models\Tenant\Examination\StaticQuestion;
use Illuminate\Database\Seeder;

class StaticQuestionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all questions
        $questions = Question::all();
        
        if ($questions->isEmpty()) {
            $this->command->error('Please run QuestionSeeder first');
            return;
        }
        
        // Create static questions for 70% of the questions
        $selectedQuestions = $questions->random($questions->count() * 0.7);
        
        foreach ($selectedQuestions as $question) {
            // Determine question mark based on hardness
            $questionMark = match($question->hardness) {
                '1' => rand(10, 15) / 10, // 1.0 - 1.5 points
                '2' => rand(15, 25) / 10, // 1.5 - 2.5 points
                '3' => rand(25, 40) / 10, // 2.5 - 4.0 points
                default => 2.0,
            };
            
            // Create the static question
            StaticQuestion::create([
                'question_id' => $question->id,
                'question_mark' => $questionMark,
            ]);
        }
    }
}
