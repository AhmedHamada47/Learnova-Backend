<?php

namespace Database\Seeders\tenant\Examination;

use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\EducationLevel;
use App\Models\Tenant\Examination\ExamCategory;
use App\Models\Tenant\Examination\ExamItem;
use App\Models\Tenant\Examination\OnlineExam;
use App\Models\Tenant\Examination\RandomQuestionsGroup;
use App\Models\Tenant\Examination\StaticQuestion;
use App\Models\Tenant\Users\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Ramsey\Uuid\Uuid;

class OnlineExamSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all();
        $courses = Course::all();
        $levels = EducationLevel::all();
        $categories = ExamCategory::all();

        if ($users->isEmpty() || $courses->isEmpty() || $levels->isEmpty() || $categories->isEmpty()) {
            $this->command->info('Required data is missing. Make sure you have users, courses, education levels, and exam categories seeded first.');
            return;
        }

        // Create past exams
        for ($i = 0; $i < 5; $i++) {
            $exam = $this->createExam(false, true, false);
            $this->createExamItems($exam);
        }

        // Create current exams
        for ($i = 0; $i < 3; $i++) {
            $exam = $this->createExam(true, false, false);
            $this->createExamItems($exam);
        }

        // Create future exams
        for ($i = 0; $i < 2; $i++) {
            $exam = $this->createExam(false, false, true);
            $this->createExamItems($exam);
        }
    }

    private function createExam(bool $current = false, bool $past = false, bool $future = false): OnlineExam
    {
        $users = User::all();
        $courses = Course::all();
        $levels = EducationLevel::all();
        $categories = ExamCategory::all();

        $startAt = null;
        $endAt = null;

        if ($past) {
            $startAt = Carbon::now()->subMonths(rand(1, 6));
            $endAt = (clone $startAt)->addDays(rand(7, 21));
        } elseif ($current) {
            $startAt = Carbon::now()->subDays(rand(1, 5));
            $endAt = Carbon::now()->addDays(rand(2, 10));
        } elseif ($future) {
            $startAt = Carbon::now()->addDays(rand(5, 30));
            $endAt = (clone $startAt)->addDays(rand(7, 21));
        }

        return OnlineExam::create([
            'uuid' => Uuid::uuid4()->toString(),
            'name' => 'Exam: ' . fake()->words(3, true),
            'description' => fake()->paragraph(),
            'allowed_chances' => fake()->numberBetween(1, 3),
            'duration_in_seconds' => fake()->randomElement([1800, 2700, 3600, 5400, 7200]), // 30, 45, 60, 90, 120 minutes
            'min_percentage' => fake()->randomElement([50, 60, 70, 75, 80, 90]),
            'is_published' => $past || $current,
            'show_student_answers_after_finish' => fake()->boolean(70),
            'show_correct_answers_after_finish' => fake()->boolean(50),
            'show_correct_answers_directly' => fake()->boolean(30),
            'show_explanation' => fake()->boolean(60),
            'question_number' => fake()->numberBetween(10, 50),
            'random_questions' => fake()->boolean(50),
            'education_level_id' => $levels->random()->uuid,
            'exam_category_id' => $categories->random()->uuid,
            'course_id' => $courses->random()->uuid,
            'user_id' => $users->random()->uuid,
            'start_at' => $startAt,
            'end_at' => $endAt,
        ]);
    }

    private function createExamItems(OnlineExam $exam): void
    {
        $useRandomQuestions = $exam->random_questions;
        $totalItems = $exam->question_number;

        if ($useRandomQuestions) {
            // Create random question groups
            $itemsCreated = 0;
            while ($itemsCreated < $totalItems) {
                $questionsInGroup = min(rand(3, 10), $totalItems - $itemsCreated);
                $itemsCreated += $questionsInGroup;

                $randomGroup = RandomQuestionsGroup::factory()->create([
                    'question_count' => $questionsInGroup,
                ]);

                ExamItem::create([
                    'uuid' => Uuid::uuid4()->toString(),
                    'order' => $itemsCreated,
                    'examable_type' => OnlineExam::class,
                    'examable_id' => $exam->uuid,
                    'linkable_type' => RandomQuestionsGroup::class,
                    'linkable_id' => $randomGroup->uuid,
                ]);
            }
        } else {
            // Create static questions
            for ($i = 0; $i < $totalItems; $i++) {
                $staticQuestion = StaticQuestion::factory()->create();

                ExamItem::create([
                    'uuid' => Uuid::uuid4()->toString(),
                    'order' => $i + 1,
                    'examable_type' => OnlineExam::class,
                    'examable_id' => $exam->uuid,
                    'linkable_type' => StaticQuestion::class,
                    'linkable_id' => $staticQuestion->uuid,
                ]);
            }
        }
    }
}
