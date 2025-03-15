<?php

namespace Database\Seeders\tenant\Examination;

use App\Models\Tenant\Examination\OfflineExamModel;
use App\Models\Tenant\Examination\OfflineExamModelsQuestion;
use App\Models\Tenant\Examination\OfflineExamStudentAnswer;
use App\Models\Tenant\Users\User;
use Illuminate\Database\Seeder;

class OfflineExamStudentAnswerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all exam models
        $examModels = OfflineExamModel::whereHas('offlineExam', function ($query) {
            $query->where('status', 'finished'); // Only create answers for finished exams
        })->get();

        if ($examModels->isEmpty()) {
            $this->command->info('No finished offline exam models found.');
            return;
        }

        // Get all students
        $students = User::role('student')->get();

        if ($students->isEmpty()) {
            $this->command->info('No students found. Creating sample students...');
            $students = User::factory()->count(10)->create();
        }

        $this->command->info('Creating student answers for offline exams...');

        // For each exam model, assign students and create answers
        foreach ($examModels as $model) {
            // Determine how many students will get this model
            $studentCount = rand(1, min(5, count($students)));
            $selectedStudents = $students->random($studentCount);

            // Get questions for this model
            $modelQuestions = OfflineExamModelsQuestion::where('offline_exam_models_id', $model->id)->get();

            if ($modelQuestions->isEmpty()) {
                continue;
            }

            // For each selected student, create answers
            foreach ($selectedStudents as $student) {
                // For each question, create a student answer
                foreach ($modelQuestions as $modelQuestion) {
                    // Randomly determine if this will be a good, average, or poor answer
                    $answerQuality = rand(1, 10);

                    if ($answerQuality >= 8) {
                        // Good answer (80-100% of max marks)
                        $mark = round($modelQuestion->max_mark * (rand(80, 100) / 100), 1);
                        OfflineExamStudentAnswer::factory()->create([
                            'user_id' => $student->id,
                            'offline_exam_model_id' => $model->id,
                            'student_awarded_mark' => $mark,
                        ]);
                    } elseif ($answerQuality >= 4) {
                        // Average answer (40-79% of max marks)
                        $mark = round($modelQuestion->max_mark * (rand(40, 79) / 100), 1);
                        OfflineExamStudentAnswer::factory()->create([
                            'user_id' => $student->id,
                            'offline_exam_model_id' => $model->id,
                            'student_awarded_mark' => $mark,
                        ]);
                    } else {
                        // Poor answer (0-39% of max marks)
                        $mark = round($modelQuestion->max_mark * (rand(0, 39) / 100), 1);
                        OfflineExamStudentAnswer::factory()->failed()->create([
                            'user_id' => $student->id,
                            'offline_exam_model_id' => $model->id,
                            'student_awarded_mark' => $mark,
                        ]);
                    }
                }
            }
        }

        $this->command->info('Student answers created successfully.');
    }
}
