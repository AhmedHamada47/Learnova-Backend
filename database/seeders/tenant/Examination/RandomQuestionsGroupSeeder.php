<?php

namespace Database\Seeders\tenant\Examination;

use App\Models\Tenant\Education\CourseIdea;
use App\Models\Tenant\Examination\RandomQuestionsGroup;
use Illuminate\Database\Seeder;

class RandomQuestionsGroupSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all course ideas
        $courseIdeas = CourseIdea::all();

        if ($courseIdeas->isEmpty()) {
            $this->command->info('No course ideas found. Please run CourseIdeaSeeder first.');
            return;
        }

        $this->command->info('Creating random question groups...');

        // Create random question groups for each course idea
        foreach ($courseIdeas as $courseIdea) {
            // Create easy questions group
            RandomQuestionsGroup::factory()
                ->easyQuestions()
                ->create([
                    'course_idea_id' => $courseIdea->id,
                    'question_count' => rand(3, 5),
                    'question_mark' => 1.0,
                ]);

            // Create medium questions group
            RandomQuestionsGroup::factory()
                ->mediumQuestions()
                ->create([
                    'course_idea_id' => $courseIdea->id,
                    'question_count' => rand(2, 4),
                    'question_mark' => 2.0,
                ]);

            // Create hard questions group
            RandomQuestionsGroup::factory()
                ->hardQuestions()
                ->create([
                    'course_idea_id' => $courseIdea->id,
                    'question_count' => rand(1, 3),
                    'question_mark' => 3.0,
                ]);
        }

        $this->command->info('Random question groups created successfully.');
    }
}
