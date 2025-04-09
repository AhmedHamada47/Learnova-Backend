<?php

namespace Database\Seeders\tenant\Examination;

use App\Enums\UserType;
use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\EducationLevel;
use App\Models\Tenant\Examination\ExamCategory;
use App\Models\Tenant\Examination\OnlineExam;
use App\Models\Tenant\Users\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class OnlineExamSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get prerequisite data
        $courses = Course::all();
        $examCategories = ExamCategory::all();
        $educationLevels = EducationLevel::all();
        $users = User::whereIn('type', ['instructor', 'moderator'])->get();
        
        if ($courses->isEmpty() || $examCategories->isEmpty() || $educationLevels->isEmpty() || $users->isEmpty()) {
            $this->command->error('Please ensure Courses, ExamCategories, EducationLevels, and Users are seeded first');
            return;
        }
        
        // Define possible durations (in seconds)
        $possibleDurations = [
            10 * 60,    // 10 minutes
            15 * 60,    // 15 minutes
            20 * 60,    // 20 minutes
            30 * 60,    // 30 minutes
            45 * 60,    // 45 minutes
            60 * 60,    // 1 hour
            90 * 60,    // 1.5 hours
            120 * 60,   // 2 hours
        ];
        
        // Define exam name templates
        $examNameTemplates = [
            'اختبار %s - الوحدة %d',
            'امتحان %s - الفصل %s',
            'اختبار قصير - %s',
            'تقييم %s - الدرس %d',
            'اختبار نصف الفصل - %s',
            'الاختبار النهائي - %s',
        ];
        
        // Create 2-4 online exams for each course
        foreach ($courses as $course) {
            $examCount = rand(2, 4);
            
            for ($i = 0; $i < $examCount; $i++) {
                // Select random values for exam properties
                $user = $users->random();
                $examCategory = $examCategories->random();
                $educationLevel = $educationLevels->where('id', $course->educational_level_id)->first();
                // If education level not found, use a random one
                if (!$educationLevel) {
                    $educationLevel = $educationLevels->random();
                }
                $duration = $possibleDurations[array_rand($possibleDurations)];
                $allowedChances = rand(1, 3);
                $minPercentage = rand(50, 70);
                $questionNumber = rand(10, 30);
                
                // Set random booleans for exam settings
                $isPublished = (bool)rand(0, 1);
                $showStudentAnswers = (bool)rand(0, 1);
                $showCorrectAnswers = (bool)rand(0, 1);
                $showCorrectDirectly = $showCorrectAnswers ? (bool)rand(0, 1) : false;
                $showExplanation = (bool)rand(0, 1);
                $randomQuestions = (bool)rand(0, 1);
                
                // Set exam start/end dates
                $now = Carbon::now();
                $startAt = $isPublished ? $now->copy()->subDays(rand(0, 10)) : $now->copy()->addDays(rand(1, 7));
                $endAt = $startAt->copy()->addDays(rand(3, 14));
                
                // Generate a name for the exam
                $nameTemplate = $examNameTemplates[array_rand($examNameTemplates)];
                $unitOrLessonNumber = rand(1, 8);
                $semester = rand(1, 2) == 1 ? 'الأول' : 'الثاني';
                $examName = sprintf($nameTemplate, $course->name, $unitOrLessonNumber);
                $examName = str_replace('%s', $semester, $examName); // Replace any remaining %s with semester
                
                // Create the exam
                OnlineExam::create([
                    'name' => $examName,
                    'description' => "وصف اختبار {$course->name}. يرجى الاطلاع على المواد الدراسية قبل بدء الاختبار.",
                    'allowed_chances' => $allowedChances,
                    'duration_in_seconds' => $duration,
                    'min_percentage' => $minPercentage,
                    'is_published' => $isPublished,
                    'show_student_answers_after_finish' => $showStudentAnswers,
                    'show_correct_answers_after_finish' => $showCorrectAnswers,
                    'show_correct_answers_directly' => $showCorrectDirectly,
                    'show_explanation' => $showExplanation,
                    'question_number' => $questionNumber,
                    'random_questions' => $randomQuestions,
                    'education_level_id' => $educationLevel->id,
                    'exam_category_id' => $examCategory->id,
                    'course_id' => $course->id,
                    'user_id' => $user->id,
                    'start_at' => $startAt,
                    'end_at' => $endAt,
                ]);
            }
        }
    }
}
