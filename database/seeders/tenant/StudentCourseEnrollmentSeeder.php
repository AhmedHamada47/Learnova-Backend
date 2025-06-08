<?php

namespace Database\Seeders\tenant;

use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\EducationSemester;
use App\Models\Tenant\Education\StudentCourseEnrollment;
use App\Models\Tenant\Users\User;
use Illuminate\Database\Seeder;

class StudentCourseEnrollmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get students (users with role 'user')
        $students = User::where('type', 'student')->get();

        // If no students, create some
        if ($students->isEmpty()) {
            $this->command->info('No students found, creating sample students...');
            
            // Create 5 sample students
            for ($i = 1; $i <= 5; $i++) {
                $students->push(User::create([
                    'name' => "طالب تجريبي {$i}",
                    'email' => "student{$i}@test.com",
                    'password' => bcrypt('password'),
                    'type' => 'student',
                    'extra_info' => json_encode(['education_level_id' => 1]),
                ]));
            }
        }

        // Get all courses
        $courses = Course::all();

        // If no courses, abort
        if ($courses->isEmpty()) {
            $this->command->info('No courses found, skipping StudentCourseEnrollment seeding.');
            return;
        }

        // Get all semesters
        $semesters = EducationSemester::all();

        // If no semesters, abort
        if ($semesters->isEmpty()) {
            $this->command->info('No semesters found, skipping StudentCourseEnrollment seeding.');
            return;
        }

        $activeSemester = $semesters->where('active', true)->first();

        // If no active semester, use first semester
        if (!$activeSemester) {
            $activeSemester = $semesters->first();
        }

        $this->command->info("Creating enrollments for {$students->count()} students in {$courses->count()} courses...");

        // Enroll each student in 3-5 random courses for the active semester
        foreach ($students as $student) {
            // Select random 3-5 courses for this student
            $studentCourses = $courses->random(min(rand(3, 5), $courses->count()));

            foreach ($studentCourses as $course) {
                // Use firstOrCreate to prevent duplicate entries
                StudentCourseEnrollment::firstOrCreate([
                    'user_id' => $student->id,
                    'course_id' => $course->id,
                    'semester_id' => $activeSemester->id,
                ], [
                    'status' => 'active',
                    'enrollment_date' => now()->toDateString(),
                ]);
            }

            $this->command->info("Enrolled student: {$student->name} in {$studentCourses->count()} courses");
        }

        // For older semesters, also create some enrollments
        $olderSemesters = $semesters->where('id', '!=', $activeSemester->id)->take(2); // Only last 2 semesters

        foreach ($olderSemesters as $semester) {
            foreach ($students as $student) {
                // 60% chance of this student being enrolled in this semester
                if (rand(1, 100) <= 60) {
                    // Select random 2-4 courses for this student in this semester
                    $studentCourses = $courses->random(min(rand(2, 4), $courses->count()));

                    foreach ($studentCourses as $course) {
                        // Use firstOrCreate to prevent duplicate entries
                        StudentCourseEnrollment::firstOrCreate([
                            'user_id' => $student->id,
                            'course_id' => $course->id,
                            'semester_id' => $semester->id,
                        ], [
                            'status' => rand(1, 100) <= 80 ? 'active' : 'completed',
                            'enrollment_date' => $semester->created_at?->toDateString() ?? now()->subMonths(6)->toDateString(),
                            'completion_date' => rand(1, 100) <= 20 ? now()->subMonths(rand(1, 3))->toDateString() : null,
                        ]);
                    }
                }
            }
        }

        $totalEnrollments = StudentCourseEnrollment::count();
        $this->command->info("Successfully created {$totalEnrollments} student course enrollments!");
    }
}
