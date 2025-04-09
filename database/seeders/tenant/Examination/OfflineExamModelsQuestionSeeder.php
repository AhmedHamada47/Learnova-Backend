<?php

namespace Database\Seeders\tenant\Examination;

use App\Models\Tenant\Examination\OfflineExamModel;
use App\Models\Tenant\Examination\OfflineExamModelsQuestion;
use App\Models\Tenant\Examination\Question;
use App\Models\Tenant\Users\User;
use Illuminate\Database\Seeder;

class OfflineExamModelsQuestionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all offline exam models
        $offlineExamModels = OfflineExamModel::with('offlineExam')->get();
        
        // Get all questions
        $questions = Question::all();
        
        // Get users who can create questions
        $creators = User::whereIn('type', ['instructor', 'moderator'])->get();
        
        if ($offlineExamModels->isEmpty() || $questions->isEmpty() || $creators->isEmpty()) {
            $this->command->error('Please run OfflineExamModelSeeder, QuestionSeeder, and UsersSeeder first');
            return;
        }
        
        foreach ($offlineExamModels as $model) {
            // Get the related offline exam
            $offlineExam = $model->offlineExam;
            
            if (!$offlineExam) {
                continue;
            }
            
            // Get questions relevant to this exam's course
            $courseQuestions = $questions->filter(function ($question) use ($offlineExam) {
                $courseIdea = $question->courseIdea;
                return $courseIdea && $courseIdea->course_id === $offlineExam->course_id;
            });
            
            // If no course questions, use random questions
            if ($courseQuestions->isEmpty()) {
                $courseQuestions = $questions;
            }
            
            // Determine number of questions (8-15 questions)
            $questionCount = rand(8, 15);
            
            // Select random questions for this model
            $selectedQuestions = $courseQuestions->random(min($questionCount, $courseQuestions->count()));
            
            // Determine total marks for this exam
            $totalMarks = $offlineExam->total_marks;
            
            // Calculate average mark per question
            $avgMarkPerQuestion = $totalMarks / $selectedQuestions->count();
            
            // Assign questions to the model
            foreach ($selectedQuestions as $question) {
                // Determine max mark based on question hardness
                $maxMark = round(match($question->hardness) {
                    '1' => $avgMarkPerQuestion * 0.8,
                    '2' => $avgMarkPerQuestion * 1.0,
                    '3' => $avgMarkPerQuestion * 1.2,
                    default => $avgMarkPerQuestion,
                });
                
                // Ensure marks add up reasonably
                $maxMark = max(1, min(20, $maxMark)); // Between 1 and 20 points
                
                // Select a creator
                $creator = $creators->random();
                
                // Create the question assignment
                OfflineExamModelsQuestion::create([
                    'offline_exam_models_id' => $model->id,
                    'max_mark' => $maxMark,
                    'creator_id' => $creator->id,
                    'question_id' => $question->id,
                ]);
            }
        }
    }
}
