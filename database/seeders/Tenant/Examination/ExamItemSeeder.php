<?php

namespace Database\Seeders\Tenant\Examination;

use App\Models\Tenant\Examination\ExamItem;
use App\Models\Tenant\Examination\OnlineExam;
use App\Models\Tenant\Examination\RandomQuestionsGroup;
use App\Models\Tenant\Examination\StaticQuestion;
use Illuminate\Database\Seeder;
use Ramsey\Uuid\Uuid;

class ExamItemSeeder extends Seeder
{
    public function run(): void
    {
        // This seeder can be used to add additional exam items if needed
        // Most exam items should already be created by the OnlineExamSeeder

        // Check if we have any exams without items
        $exams = OnlineExam::doesntHave('examItems')->get();

        if ($exams->isEmpty()) {
            $this->command->info('All online exams already have items. No additional items needed.');
            return;
        }

        $this->command->info("Found {$exams->count()} exams without items. Adding items now...");

        $staticQuestions = StaticQuestion::all();

        if ($staticQuestions->isEmpty()) {
            $this->command->info('No static questions found. Run the StaticQuestionSeeder first.');
            return;
        }

        foreach ($exams as $exam) {
            $questionCount = $exam->question_number;

            // If the exam is set to use random questions, create question groups
            if ($exam->random_questions) {
                $this->addRandomQuestionGroups($exam, $questionCount);
            } else {
                // Otherwise, add static questions
                $this->addStaticQuestions($exam, $questionCount, $staticQuestions);
            }
        }

        $this->command->info('Exam items seeded successfully.');
    }

    /**
     * Add random question groups to an exam
     */
    private function addRandomQuestionGroups(OnlineExam $exam, int $totalQuestions): void
    {
        $remainingQuestions = $totalQuestions;
        $order = 1;

        // Find any existing CourseIdeas to link to
        $courseIdeas = $exam->course->ideas;

        if ($courseIdeas->isEmpty()) {
            $this->command->info("No course ideas found for course {$exam->course->name}. Skipping random question groups.");
            // Fall back to static questions
            $this->addStaticQuestions($exam, $totalQuestions, StaticQuestion::all());
            return;
        }

        while ($remainingQuestions > 0) {
            $groupSize = min(rand(3, 10), $remainingQuestions);
            $remainingQuestions -= $groupSize;

            // Create a random question group
            $randomGroup = RandomQuestionsGroup::create([
                'uuid' => Uuid::uuid4()->toString(),
                'question_count' => $groupSize,
                'hardness_level' => rand(1, 5),
                'question_mark' => rand(1, 5),
                'course_idea_id' => $courseIdeas->random()->uuid,
            ]);

            // Link the group to the exam
            ExamItem::create([
                'uuid' => Uuid::uuid4()->toString(),
                'order' => $order++,
                'examable_type' => OnlineExam::class,
                'examable_id' => $exam->uuid,
                'linkable_type' => RandomQuestionsGroup::class,
                'linkable_id' => $randomGroup->uuid,
            ]);
        }
    }

    /**
     * Add static questions to an exam
     */
    private function addStaticQuestions(OnlineExam $exam, int $questionCount, $staticQuestions): void
    {
        // If we don't have enough static questions, use what we have
        $count = min($questionCount, $staticQuestions->count());
        $selectedQuestions = $staticQuestions->random($count);

        foreach ($selectedQuestions as $index => $question) {
            // Link the question to the exam
            ExamItem::create([
                'uuid' => Uuid::uuid4()->toString(),
                'order' => $index + 1,
                'examable_type' => OnlineExam::class,
                'examable_id' => $exam->uuid,
                'linkable_type' => StaticQuestion::class,
                'linkable_id' => $question->uuid,
            ]);
        }
    }
}
