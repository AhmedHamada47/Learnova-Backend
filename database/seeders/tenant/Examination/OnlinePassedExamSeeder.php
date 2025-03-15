<?php

namespace Database\Seeders\tenant\Examination;

use App\Models\Tenant\Education\EducationSemester;
use App\Models\Tenant\Examination\OnlineExam;
use App\Models\Tenant\Examination\OnlinePassedExam;
use App\Models\Tenant\Users\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Ramsey\Uuid\Uuid;

class OnlinePassedExamSeeder extends Seeder
{
    public function run(): void
    {
        // Get required relations
        $users = User::all();
        $pastExams = OnlineExam::where('end_at', '<', Carbon::now())
            ->where('is_published', true)
            ->get();
        $currentExams = OnlineExam::where('start_at', '<=', Carbon::now())
            ->where('end_at', '>=', Carbon::now())
            ->where('is_published', true)
            ->get();
        $semesters = EducationSemester::all();

        if ($users->isEmpty() || $pastExams->isEmpty() || $semesters->isEmpty()) {
            $this->command->info('No users, past exams, or semesters found. Make sure to seed those first.');
            return;
        }

        // Create passed exams for past exams
        $this->command->info('Creating passed exams for completed exams...');
        foreach ($pastExams as $exam) {
            $this->createPassedExamsForExam($exam, $users, $semesters, true);
        }

        // Create some in-progress exams for current exams
        if ($currentExams->isNotEmpty()) {
            $this->command->info('Creating some in-progress exams...');
            foreach ($currentExams as $exam) {
                $this->createPassedExamsForExam($exam, $users, $semesters, false);
            }
        }

        $this->command->info('Online passed exams seeded successfully.');
    }

    /**
     * Create passed exams for a specific exam
     */
    private function createPassedExamsForExam(OnlineExam $exam, $users, $semesters, bool $completed): void
    {
        // Determine how many students took this exam
        $studentCount = rand(5, min(30, $users->count()));
        $selectedStudents = $users->random($studentCount);
        $activeSemester = $semesters->firstWhere('active', true) ?? $semesters->random();

        foreach ($selectedStudents as $student) {
            // Determine student performance
            $studentPercentage = $completed
                ? rand(30, 100)
                : null;

            $chance = rand(1, $exam->allowed_chances);

            $startAt = clone $exam->start_at;
            $startAt->addDays(rand(0, max(1, $exam->end_at->diffInDays($exam->start_at) - 1)));

            $endAt = null;
            if ($completed) {
                $durationInSeconds = min(
                    $exam->duration_in_seconds,
                    $exam->end_at->diffInSeconds($startAt)
                );
                $endAt = (clone $startAt)->addSeconds($durationInSeconds);
            }

            OnlinePassedExam::create([
                'uuid' => Uuid::uuid4()->toString(),
                'current_student_chance' => $chance,
                'student_total_chance' => $exam->allowed_chances,
                'student_percentage' => $studentPercentage,
                'is_finished' => $completed,
                'is_answers_available' => $completed && $exam->show_student_answers_after_finish,
                'user_id' => $student->uuid,
                'online_exam_id' => $exam->uuid,
                'semester_id' => $activeSemester->uuid,
                'start_at' => $startAt,
                'end_at' => $endAt,
            ]);
        }
    }
}
