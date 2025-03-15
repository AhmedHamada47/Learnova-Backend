<?php

namespace Database\Seeders\Tenant\Examination;

use App\Models\Tenant\Examination\Question;
use App\Models\Tenant\Examination\OfflineExamModel;
use App\Models\Tenant\Examination\OfflineExamModelsQuestion;
use App\Models\Tenant\Users\User;
use Illuminate\Database\Seeder;

class OfflineExamModelsQuestionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all exam models
        $examModels = OfflineExamModel::with('offlineExam.course')->get();

        if ($examModels->isEmpty()) {
            $this->command->info('No offline exam models found. Please run OfflineExamModelSeeder first.');
            return;
        }

        // Get all questions
        $questions = Question::all();

        if ($questions->isEmpty()) {
            $this->command->info('No questions found. Please create questions first.');
            return;
        }

        // Get a teacher user to be the creator
        $creator = User::first();
        if (!$creator) {
            $creator = User::factory()->create();
        }

        $this->command->info('Adding questions to offline exam models...');

        // For each exam model, add questions
        foreach ($examModels as $model) {
            // Get the course ID for this exam
            $courseId = $model->offlineExam->course_id;

            // Get questions for this course
            $courseQuestions = $questions->where('course_id', $courseId);

            if ($courseQuestions->isEmpty()) {
                $this->command->info("No questions found for course ID {$courseId}. Skipping model {$model->model_code}.");
                continue;
            }

            // Randomly select 10-15 questions for this model
            $questionCount = rand(10, 15);
            $selectedQuestions = $courseQuestions->random(min($questionCount, $courseQuestions->count()));

            // Add questions to the model
            foreach ($selectedQuestions as $question) {
                OfflineExamModelsQuestion::factory()->create([
                    'offline_exam_models_id' => $model->id,
                    'question_id' => $question->id,
                    'creator_id' => $creator->id,
                    'max_mark' => rand(1, 5),
                ]);
            }
        }

        $this->command->info('Offline exam model questions created successfully.');
    }
}
