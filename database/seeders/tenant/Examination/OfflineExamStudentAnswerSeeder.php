<?php

namespace Database\Seeders\tenant\Examination;

use App\Enums\UserType;
use App\Models\Tenant\Examination\OfflineExam;
use App\Models\Tenant\Examination\OfflineExamModel;
use App\Models\Tenant\Examination\OfflineExamStudentAnswer;
use App\Models\Tenant\Users\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class OfflineExamStudentAnswerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all offline exam models
        $offlineExamModels = OfflineExamModel::with(['offlineExam', 'questions'])->get();
        
        // Get students
        $students = User::where('type', UserType::STUDENT->value)->get();
        
        if ($offlineExamModels->isEmpty() || $students->isEmpty()) {
            $this->command->error('Please run OfflineExamModelSeeder, OfflineExamModelsQuestionSeeder and UsersSeeder first');
            return;
        }
        
        foreach ($offlineExamModels as $model) {
            // Get the related offline exam
            $offlineExam = $model->offlineExam;
            
            if (!$offlineExam) {
                continue;
            }
            
            // Skip exams that are in the future
            if ($offlineExam->examine_at && Carbon::parse($offlineExam->examine_at)->isFuture()) {
                continue;
            }
            
            // Get model questions and their max marks
            $questions = $model->questions;
            $totalPossibleMarks = $questions->sum('max_mark');
            
            if ($questions->isEmpty() || $totalPossibleMarks == 0) {
                continue;
            }
            
            // Determine number of students who took this exam model (30-60% of students)
            $studentCount = rand(30, 60) * $students->count() / 100;
            
            // Select random students
            $selectedStudents = $students->random(min($studentCount, $students->count()));
            
            foreach ($selectedStudents as $student) {
                // Generate a normal distribution for student performance
                // Mean around 70% with standard deviation of 15%
                $performanceRatio = $this->normalRandom(0.7, 0.15);
                
                // Keep performance between 30% and 100%
                $performanceRatio = max(0.3, min(1.0, $performanceRatio));
                
                // Calculate student's total mark
                $studentAwardedMark = round($totalPossibleMarks * $performanceRatio);
                
                // Create the student answer record
                OfflineExamStudentAnswer::create([
                    'student_awarded_mark' => $studentAwardedMark,
                    'user_id' => $student->id,
                    'offline_exam_model_id' => $model->id,
                ]);
            }
        }
    }
    
    /**
     * Generate a normally distributed random number
     * 
     * @param float $mean Mean of the distribution
     * @param float $std Standard deviation
     * @return float A random value from the normal distribution
     */
    private function normalRandom(float $mean = 0.0, float $std = 1.0): float
    {
        // Box-Muller transform to generate normal distribution
        $u1 = rand() / getrandmax();
        $u2 = rand() / getrandmax();
        
        $z0 = sqrt(-2.0 * log($u1)) * cos(2.0 * M_PI * $u2);
        
        return $z0 * $std + $mean;
    }
}
