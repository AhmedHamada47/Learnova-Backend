<?php

namespace Database\Seeders\tenant\Academic;

use App\Models\Tenant\Examination\Choice;
use App\Models\Tenant\Examination\Question;
use Faker\Factory as Faker;
use Illuminate\Database\Seeder;

class ChoiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {
        $faker = Faker::create();
        $questions = Question::all();

        if ($questions->isEmpty()) {
            $this->command->info('No questions found. Please run QuestionSeeder first.');
            return;
        }

        foreach ($questions as $question) {
            $correctChoiceIndex = rand(1, 4);

            for ($i = 1; $i <= 4; $i++) {
                Choice::create([
                    'text' => $faker->sentence(),
                    'is_correct' => ($i === $correctChoiceIndex),
                    'question_id' => $question->id,
                    'order' => $i,
                ]);
            }
        }
    }
}
