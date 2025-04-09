<?php

namespace Database\Seeders\tenant\Examination;

use App\Enums\UserType;
use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\EducationLevel;
use App\Models\Tenant\Examination\ExamCategory;
use App\Models\Tenant\Examination\OfflineExam;
use App\Models\Tenant\Users\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class OfflineExamSeeder extends Seeder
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
        
        // Define exam name templates
        $examNameTemplates = [
            'اختبار تحريري - %s - الوحدة %d',
            'امتحان ورقي - %s - الفصل %s',
            'اختبار نهاية الفصل - %s',
            'الامتحان النهائي - %s',
            'اختبار الفصل %s - %s',
        ];
        
        // Create 1-2 offline exams for each course
        foreach ($courses as $course) {
            $examCount = rand(1, 2);
            
            for ($i = 0; $i < $examCount; $i++) {
                // Select random values for exam properties
                $creator = $users->random();
                $instructor = $users->random();
                $examCategory = $examCategories->random();
                $educationLevel = $educationLevels->where('id', $course->educational_level_id)->first();
                // If education level not found, use a random one
                if (!$educationLevel) {
                    $educationLevel = $educationLevels->random();
                }
                $totalMarks = rand(5, 10) * 10; // 50, 60, 70, 80, 90, 100
                
                // Set exam date (in the future)
                $examineAt = Carbon::now()->addDays(rand(5, 30))->setHour(rand(9, 15))->setMinute(0)->setSecond(0);
                
                // Generate a name for the exam
                $nameTemplate = $examNameTemplates[array_rand($examNameTemplates)];
                $unitNumber = rand(1, 8);
                $semester = rand(1, 2) == 1 ? 'الأول' : 'الثاني';
                $examName = sprintf($nameTemplate, $course->name, $unitNumber);
                $examName = str_replace('%s', $semester, $examName); // Replace any remaining %s with semester
                
                // Create the exam
                OfflineExam::create([
                    'name' => $examName,
                    'description' => "امتحان {$course->name} التحريري. يرجى الاستعداد جيداً والحضور قبل الموعد بـ 15 دقيقة.",
                    'total_marks' => $totalMarks,
                    'education_level_id' => $educationLevel->id,
                    'exam_category_id' => $examCategory->id,
                    'course_id' => $course->id,
                    'creator_id' => $creator->id,
                    'instructor_id' => $instructor->id,
                    'examine_at' => $examineAt,
                ]);
            }
        }
    }
}
