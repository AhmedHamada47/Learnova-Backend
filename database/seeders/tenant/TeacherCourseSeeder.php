<?php
//
//namespace Database\Seeders\tenant;
//
//use App\Enums\UserType;
//use App\Models\Tenant\Education\Course;
//use App\Models\Tenant\Education\EducationSemester;
//use App\Models\Tenant\Education\TeacherCourse;
//use App\Models\Tenant\Users\User;
//use Illuminate\Database\Seeder;
//
//class TeacherCourseSeeder extends Seeder
//{
//    /**
//     * Run the database seeds.
//     */
//    public function run(): void
//    {
//        // Get instructors
//        $instructors = User::where('type', UserType::INSTRUCTOR->value)->get();
//
//        // If no instructors, get any user
//        if ($instructors->isEmpty()) {
//            $this->command->info('No instructors found, skipping TeacherCourse seeding.');
//            return;
//        }
//
//        // Get all courses
//        $courses = Course::all();
//
//        // If no courses, abort
//        if ($courses->isEmpty()) {
//            $this->command->info('No courses found, skipping TeacherCourse seeding.');
//            return;
//        }
//
//        // Get all semesters
//        $semesters = EducationSemester::all();
//
//        // If no semesters, abort
//        if ($semesters->isEmpty()) {
//            $this->command->info('No semesters found, skipping TeacherCourse seeding.');
//            return;
//        }
//
//        $activeSemester = $semesters->where('active', true)->first();
//
//        // If no active semester, use first semester
//        if (!$activeSemester) {
//            $activeSemester = $semesters->first();
//        }
//
//        // Assign 2-4 courses to each instructor
//        foreach ($instructors as $instructor) {
//            // Select random 2-4 courses for this instructor
//            $instructorCourses = $courses->random(min(rand(2, 4), $courses->count()));
//
//            foreach ($instructorCourses as $course) {
//                TeacherCourse::create([
//                    'user_id' => $instructor->id,
//                    'course_id' => $course->id,
//                    'semester_id' => $activeSemester->id,
//                ]);
//            }
//        }
//
//        // For older semesters, also create some course assignments
//        $olderSemesters = $semesters->where('id', '!=', $activeSemester->id);
//
//        foreach ($olderSemesters as $semester) {
//            // Assign fewer courses in older semesters (1-3 per instructor)
//            foreach ($instructors as $instructor) {
//                // 70% chance of this instructor teaching in this semester
//                if (rand(1, 100) <= 70) {
//                    // Select random 1-3 courses for this instructor in this semester
//                    $instructorCourses = $courses->random(min(rand(1, 3), $courses->count()));
//
//                    foreach ($instructorCourses as $course) {
//                        TeacherCourse::create([
//                            'user_id' => $instructor->id,
//                            'course_id' => $course->id,
//                            'semester_id' => $semester->id,
//                        ]);
//                    }
//                }
//            }
//        }
//    }
//}


namespace Database\Seeders\tenant;

use App\Enums\UserType;
use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\EducationSemester;
use App\Models\Tenant\Education\TeacherCourse;
use App\Models\Tenant\Users\User;
use Illuminate\Database\Seeder;

class TeacherCourseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get instructors
        $instructors = User::where('type', UserType::INSTRUCTOR->value)->get();

        // If no instructors, get any user
        if ($instructors->isEmpty()) {
            $this->command->info('No instructors found, skipping TeacherCourse seeding.');
            return;
        }

        // Get all courses
        $courses = Course::all();

        // If no courses, abort
        if ($courses->isEmpty()) {
            $this->command->info('No courses found, skipping TeacherCourse seeding.');
            return;
        }

        // Get all semesters
        $semesters = EducationSemester::all();

        // If no semesters, abort
        if ($semesters->isEmpty()) {
            $this->command->info('No semesters found, skipping TeacherCourse seeding.');
            return;
        }

        $activeSemester = $semesters->where('active', true)->first();

        // If no active semester, use first semester
        if (!$activeSemester) {
            $activeSemester = $semesters->first();
        }

        // Assign 2-4 courses to each instructor
        foreach ($instructors as $instructor) {
            // Select random 2-4 courses for this instructor
            $instructorCourses = $courses->random(min(rand(2, 4), $courses->count()));

            foreach ($instructorCourses as $course) {
                // Use firstOrCreate to prevent duplicate entries
                TeacherCourse::firstOrCreate([
                    'user_id' => $instructor->id,
                    'course_id' => $course->id,
                    'semester_id' => $activeSemester->id,
                ]);
            }
        }

        // For older semesters, also create some course assignments
        $olderSemesters = $semesters->where('id', '!=', $activeSemester->id);

        foreach ($olderSemesters as $semester) {
            // Assign fewer courses in older semesters (1-3 per instructor)
            foreach ($instructors as $instructor) {
                // 70% chance of this instructor teaching in this semester
                if (rand(1, 100) <= 70) {
                    // Select random 1-3 courses for this instructor in this semester
                    $instructorCourses = $courses->random(min(rand(1, 3), $courses->count()));

                    foreach ($instructorCourses as $course) {
                        // Use firstOrCreate to prevent duplicate entries
                        TeacherCourse::firstOrCreate([
                            'user_id' => $instructor->id,
                            'course_id' => $course->id,
                            'semester_id' => $semester->id,
                        ]);
                    }
                }
            }
        }
    }
}
