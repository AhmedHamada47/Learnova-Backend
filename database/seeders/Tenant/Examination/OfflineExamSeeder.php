<?php

namespace Database\Seeders\Tenant\Examination;

use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\EducationLevel;
use App\Models\Tenant\Education\EducationSemester;
use App\Models\Tenant\Examination\ExamCategory;
use App\Models\Tenant\Examination\OfflineExam;
use App\Models\Tenant\Examination\OfflineExamModel;
use App\Models\Tenant\Examination\OfflineExamModelsQuestion;
use App\Models\Tenant\Examination\OfflineExamStudentAnswer;
use App\Models\Tenant\Examination\Question;
use App\Models\Tenant\Users\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Ramsey\Uuid\Uuid;

class OfflineExamSeeder extends Seeder
{
    private $courses;
    private $users;
    private $levels;
    private $categories;
    private $questions;
    private $semesters;

    public function run(): void
    {
        // Load required relations
        $this->users = User::all();
        $this->courses = Course::all();
        $this->levels = EducationLevel::all();
        $this->categories = ExamCategory::all();
        $this->questions = Question::all();
        $this->semesters = EducationSemester::all();

        // Check if we have required data
        if ($this->users->isEmpty() || $this->courses->isEmpty() ||
            $this->levels->isEmpty() || $this->categories->isEmpty() ||
            $this->questions->isEmpty()) {
            $this->command->error('Required data is missing. Make sure you have users, courses, education levels, questions, and exam categories seeded first.');
            return;
        }

        // Create past, current, and future exams
        $this->createPastExams();
        $this->createTodayExams();
        $this->createFutureExams();

        $this->command->info('Offline exams seeded successfully.');
    }

    /**
     * Create past exams (completed exams)
     */
    private function createPastExams(): void
    {
        $count = random_int(3, 7);
        $this->command->info("Creating {$count} past offline exams...");

        for ($i = 0; $i < $count; $i++) {
            $examineAt = Carbon::now()->subDays(rand(1, 90));

            $exam = $this->createExam(
                'Past ' . fake()->words(2, true) . ' Exam',
                $examineAt
            );

            $examModels = $this->createExamModels($exam);

            // For past exams, create student answers
            $this->createStudentAnswers($examModels);
        }
    }

    /**
     * Create exams for today
     */
    private function createTodayExams(): void
    {
        $count = random_int(1, 2);
        $this->command->info("Creating {$count} today's offline exams...");

        for ($i = 0; $i < $count; $i++) {
            $examineAt = Carbon::now()->addHours(rand(0, 12));

            $exam = $this->createExam(
                'Today\'s ' . fake()->words(2, true) . ' Exam',
                $examineAt
            );

            $this->createExamModels($exam);
        }
    }

    /**
     * Create future exams (upcoming exams)
     */
    private function createFutureExams(): void
    {
        $count = random_int(3, 7);
        $this->command->info("Creating {$count} future offline exams...");

        for ($i = 0; $i < $count; $i++) {
            $examineAt = Carbon::now()->addDays(rand(1, 60));

            $exam = $this->createExam(
                'Upcoming ' . fake()->words(2, true) . ' Exam',
                $examineAt
            );

            $this->createExamModels($exam);
        }
    }

    /**
     * Create a single offline exam with basic details
     */
    private function createExam(string $name, Carbon $examineAt): OfflineExam
    {
        return OfflineExam::create([
            'uuid' => Uuid::uuid4()->toString(),
            'name' => $name,
            'description' => fake()->paragraph(),
            'total_marks' => fake()->randomElement([50, 60, 80, 100, 120]),
            'education_level_id' => $this->levels->random()->uuid,
            'exam_category_id' => $this->categories->random()->uuid,
            'course_id' => $this->courses->random()->uuid,
            'creator_id' => $this->users->random()->uuid,
            'instructor_id' => $this->users->random()->uuid,
            'examine_at' => $examineAt,
        ]);
    }

    /**
     * Create exam models (different versions) for an exam
     */
    private function createExamModels(OfflineExam $exam): array
    {
        $modelCount = rand(1, 3);
        $modelCodes = ['A', 'B', 'C'];
        $models = [];

        for ($i = 0; $i < $modelCount; $i++) {
            $model = OfflineExamModel::create([
                'uuid' => Uuid::uuid4()->toString(),
                'model_code' => $modelCodes[$i],
                'offline_exam_id' => $exam->uuid,
            ]);

            $models[] = $model;

            $this->addQuestionsToExamModel($model, $exam);
        }

        return $models;
    }

    /**
     * Add questions to an exam model
     */
    private function addQuestionsToExamModel(OfflineExamModel $model, OfflineExam $exam): void
    {
        $totalMarks = $exam->total_marks;
        $questionCount = rand(10, 20);

        // Ensure we have enough questions
        if ($this->questions->count() < $questionCount) {
            $this->command->info("Not enough questions. Creating additional ones...");

            $additionalCount = $questionCount - $this->questions->count();
            for ($i = 0; $i < $additionalCount; $i++) {
                $this->questions->push(Question::create([
                    'uuid' => Uuid::uuid4()->toString(),
                    'title' => 'Generated question: ' . fake()->sentence() . '?',
                    'type' => fake()->randomElement(['multiple_choice', 'true_false', 'short_answer']),
                    'difficulty' => fake()->numberBetween(1, 5),
                    'creator_id' => $this->users->random()->uuid,
                    'course_idea_id' => $exam->course->ideas->random()->uuid ?? null,
                ]));
            }
        }

        // Select random questions
        $selectedQuestions = $this->questions->random($questionCount);

        // Calculate marks per question
        $baseMarkPerQuestion = floor($totalMarks / $questionCount);
        $remainingMarks = $totalMarks - ($baseMarkPerQuestion * $questionCount);

        foreach ($selectedQuestions as $index => $question) {
            // Add extra mark to some questions to distribute remaining marks
            $extraMark = ($index < $remainingMarks) ? 1 : 0;
            $mark = $baseMarkPerQuestion + $extraMark;

            OfflineExamModelsQuestion::create([
                'uuid' => Uuid::uuid4()->toString(),
                'offline_exam_models_id' => $model->uuid,
                'max_mark' => $mark,
                'creator_id' => $this->users->random()->uuid,
                'question_id' => $question->uuid,
            ]);
        }
    }

    /**
     * Create student answers for exam models
     */
    private function createStudentAnswers(array $examModels): void
    {
        // Get students (assuming students have a role or some distinction)
        $students = $this->users;

        // For each model, have some students take the exam
        foreach ($examModels as $model) {
            $studentCount = rand(5, min(20, $students->count()));
            $selectedStudents = $students->random($studentCount);

            foreach ($selectedStudents as $student) {
                // Each student has a different performance
                $maxPossibleMark = $model->offlineExam->total_marks;
                $studentMark = rand(0, $maxPossibleMark);

                OfflineExamStudentAnswer::create([
                    'uuid' => Uuid::uuid4()->toString(),
                    'student_awarded_mark' => $studentMark,
                    'user_id' => $student->uuid,
                    'offline_exam_model_id' => $model->uuid,
                ]);
            }
        }
    }
}
