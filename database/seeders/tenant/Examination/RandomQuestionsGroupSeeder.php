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
            $this->command->error('Please run CourseIdeaSeeder first');
            return;
        }
        
        // Create random question groups for course ideas
        foreach ($courseIdeas as $courseIdea) {
            // Create 1-3 random question groups per idea
            $groupCount = rand(1, 3);
            
            for ($i = 0; $i < $groupCount; $i++) {
                // Determine question count (3-10 questions)
                $questionCount = rand(3, 10);
                
                // Determine hardness level (1-3)
                $hardnessLevel = rand(1, 3);
                
                // Determine question mark (0.5-3.0 points)
                $questionMark = rand(5, 30) / 10;
                
                // Create the random questions group
                RandomQuestionsGroup::create([
                    'question_count' => $questionCount,
                    'hardness_level' => $hardnessLevel,
                    'question_mark' => $questionMark,
                    'course_idea_id' => $courseIdea->id
                ]);
            }
        }
    }
}
