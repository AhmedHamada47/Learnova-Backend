<?php

namespace Database\Seeders\tenant\Examination;

use App\Enums\UserType;
use App\Models\Tenant\Education\EducationSemester;
use App\Models\Tenant\Examination\OnlineExam;
use App\Models\Tenant\Examination\OnlinePassedExam;
use App\Models\Tenant\Users\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class OnlinePassedExamSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get published online exams
        $onlineExams = OnlineExam::where('is_published', true)->get();
        
        // Get students
        $students = User::where('type', UserType::STUDENT->value)->get();
        
        // Get active semester
        $activeSemester = EducationSemester::where('active', true)->first();
        
        // If no active semester, get the first semester
        if (!$activeSemester) {
            $activeSemester = EducationSemester::first();
        }
        
        if ($onlineExams->isEmpty() || $students->isEmpty() || !$activeSemester) {
            $this->command->error('Please ensure OnlineExamSeeder, UsersSeeder, and EducationSemesterSeeder are run first');
            return;
        }
        
        // For each published exam, create student attempts
        foreach ($onlineExams as $exam) {
            // Skip exams that haven't started yet
            if ($exam->start_at && $exam->start_at->isFuture()) {
                continue;
            }
            
            // Determine how many students attempted this exam (30-80%)
            $attemptCount = rand(30, 80) * $students->count() / 100;
            
            // Select random students
            $selectedStudents = $students->random(min($attemptCount, $students->count()));
            
            foreach ($selectedStudents as $student) {
                // Determine if the student has finished the exam
                $isFinished = (bool)rand(0, 1);
                
                // Set exam start time (between exam start_at and now)
                $startAt = $exam->start_at 
                    ? Carbon::parse($exam->start_at)->addHours(rand(0, 48)) 
                    : Carbon::now()->subDays(rand(1, 7));
                
                // If exam is finished, set end time
                $endAt = null;
                if ($isFinished) {
                    // End time is start time + some portion of the allowed duration
                    $durationRatio = rand(60, 100) / 100; // 60% to 100% of allowed time
                    $usedSeconds = $exam->duration_in_seconds * $durationRatio;
                    $endAt = $startAt->copy()->addSeconds($usedSeconds);
                }
                
                // Determine student's performance
                $studentPercentage = $isFinished ? rand(30, 100) : 0;
                
                // Determine if the student has exceeded allowed chances
                $totalChances = $exam->allowed_chances;
                $currentChance = rand(1, $totalChances);
                
                // Determine if answers are available to the student
                $isAnswersAvailable = $isFinished && (
                    ($exam->show_student_answers_after_finish || $exam->show_correct_answers_after_finish) || 
                    ($studentPercentage >= $exam->min_percentage)
                );
                
                // Create the passed exam record
                OnlinePassedExam::create([
                    'current_student_chance' => $currentChance,
                    'student_total_chance' => $totalChances,
                    'student_percentage' => $studentPercentage,
                    'is_finished' => $isFinished,
                    'is_answers_available' => $isAnswersAvailable,
                    'user_id' => $student->id,
                    'online_exam_id' => $exam->id,
                    'semester_id' => $activeSemester->id,
                    'start_at' => $startAt,
                    'end_at' => $endAt,
                ]);
            }
        }
    }
}
