<?php

namespace Database\Seeders\Tenant;

use App\Enums\UserType;
use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\CourseIdea;
use App\Models\Tenant\Education\EducationSemester;
use App\Models\Tenant\Users\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class CourseIdeaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all courses
        $courses = Course::all();
        
        // Get active semester
        $activeSemester = EducationSemester::where('active', true)->first();
        
        // If no active semester, get the first one
        if (!$activeSemester) {
            $activeSemester = EducationSemester::first();
        }
        
        // Get instructors
        $instructors = User::where('type', UserType::INSTRUCTOR->value)->get();
        
        // If no instructors, get any user
        if ($instructors->isEmpty()) {
            $instructors = User::limit(5)->get();
        }
        
        // Define course ideas for different types of courses
        $courseIdeasByType = [
            // Programming courses (like مقدمة في البرمجة)
            'programming' => [
                [
                    'name' => 'مقدمة إلى الخوارزميات والبرمجة',
                    'order' => 1,
                ],
                [
                    'name' => 'أنواع البيانات والمتغيرات',
                    'order' => 2,
                ],
                [
                    'name' => 'هياكل التحكم (الشرطية والتكرارية)',
                    'order' => 3,
                ],
                [
                    'name' => 'الدوال والإجراءات',
                    'order' => 4,
                ],
                [
                    'name' => 'المصفوفات والسلاسل',
                    'order' => 5,
                ],
                [
                    'name' => 'البرمجة الشيئية',
                    'order' => 6,
                ],
                [
                    'name' => 'التعامل مع الملفات',
                    'order' => 7,
                ],
                [
                    'name' => 'مشروع نهائي',
                    'order' => 8,
                ],
            ],
            
            // Mathematics courses
            'math' => [
                [
                    'name' => 'الأعداد والعمليات الحسابية',
                    'order' => 1,
                ],
                [
                    'name' => 'الجبر وحل المعادلات',
                    'order' => 2,
                ],
                [
                    'name' => 'الهندسة والقياسات',
                    'order' => 3,
                ],
                [
                    'name' => 'الإحصاء والاحتمالات',
                    'order' => 4,
                ],
                [
                    'name' => 'حساب المثلثات',
                    'order' => 5,
                ],
                [
                    'name' => 'التفاضل',
                    'order' => 6,
                ],
                [
                    'name' => 'التكامل',
                    'order' => 7,
                ],
                [
                    'name' => 'تطبيقات عملية',
                    'order' => 8,
                ],
            ],
            
            // Science courses
            'science' => [
                [
                    'name' => 'الكائنات الحية وتصنيفها',
                    'order' => 1,
                ],
                [
                    'name' => 'جسم الإنسان',
                    'order' => 2,
                ],
                [
                    'name' => 'النظام البيئي',
                    'order' => 3,
                ],
                [
                    'name' => 'الطاقة وأشكالها',
                    'order' => 4,
                ],
                [
                    'name' => 'المادة وخصائصها',
                    'order' => 5,
                ],
                [
                    'name' => 'القوى والحركة',
                    'order' => 6,
                ],
                [
                    'name' => 'الأرض والفضاء',
                    'order' => 7,
                ],
                [
                    'name' => 'تجارب علمية',
                    'order' => 8,
                ],
            ],
            
            // Physics courses
            'physics' => [
                [
                    'name' => 'الميكانيكا',
                    'order' => 1,
                ],
                [
                    'name' => 'الحركة في بعد واحد',
                    'order' => 2,
                ],
                [
                    'name' => 'الحركة في بعدين',
                    'order' => 3,
                ],
                [
                    'name' => 'قوانين نيوتن للحركة',
                    'order' => 4,
                ],
                [
                    'name' => 'الشغل والطاقة',
                    'order' => 5,
                ],
                [
                    'name' => 'الزخم والتصادمات',
                    'order' => 6,
                ],
                [
                    'name' => 'الحركة الدورانية',
                    'order' => 7,
                ],
                [
                    'name' => 'الجاذبية',
                    'order' => 8,
                ],
            ],
            
            // Chemistry courses
            'chemistry' => [
                [
                    'name' => 'التركيب الذري والجدول الدوري',
                    'order' => 1,
                ],
                [
                    'name' => 'الروابط الكيميائية',
                    'order' => 2,
                ],
                [
                    'name' => 'التفاعلات الكيميائية',
                    'order' => 3,
                ],
                [
                    'name' => 'الحسابات الكيميائية',
                    'order' => 4,
                ],
                [
                    'name' => 'الغازات',
                    'order' => 5,
                ],
                [
                    'name' => 'المحاليل',
                    'order' => 6,
                ],
                [
                    'name' => 'الأحماض والقواعد',
                    'order' => 7,
                ],
                [
                    'name' => 'الكيمياء العضوية',
                    'order' => 8,
                ],
            ],
            
            // Arabic language courses
            'arabic' => [
                [
                    'name' => 'القراءة والفهم',
                    'order' => 1,
                ],
                [
                    'name' => 'قواعد النحو والصرف',
                    'order' => 2,
                ],
                [
                    'name' => 'البلاغة والتعبير',
                    'order' => 3,
                ],
                [
                    'name' => 'الشعر العربي',
                    'order' => 4,
                ],
                [
                    'name' => 'النثر العربي',
                    'order' => 5,
                ],
                [
                    'name' => 'الأدب العربي القديم',
                    'order' => 6,
                ],
                [
                    'name' => 'الأدب العربي الحديث',
                    'order' => 7,
                ],
                [
                    'name' => 'الإنشاء والتعبير',
                    'order' => 8,
                ],
            ],
            
            // Quran courses
            'quran' => [
                [
                    'name' => 'أحكام التجويد',
                    'order' => 1,
                ],
                [
                    'name' => 'مخارج الحروف',
                    'order' => 2,
                ],
                [
                    'name' => 'صفات الحروف',
                    'order' => 3,
                ],
                [
                    'name' => 'أحكام النون الساكنة والتنوين',
                    'order' => 4,
                ],
                [
                    'name' => 'أحكام الميم الساكنة',
                    'order' => 5,
                ],
                [
                    'name' => 'المدود وأنواعها',
                    'order' => 6,
                ],
                [
                    'name' => 'الوقف والابتداء',
                    'order' => 7,
                ],
                [
                    'name' => 'تطبيقات عملية على التلاوة',
                    'order' => 8,
                ],
            ],
            
            // Medical courses
            'medical' => [
                [
                    'name' => 'التشريح البشري',
                    'order' => 1,
                ],
                [
                    'name' => 'وظائف الأعضاء',
                    'order' => 2,
                ],
                [
                    'name' => 'الكيمياء الحيوية',
                    'order' => 3,
                ],
                [
                    'name' => 'علم الأنسجة',
                    'order' => 4,
                ],
                [
                    'name' => 'علم الأمراض',
                    'order' => 5,
                ],
                [
                    'name' => 'علم الأدوية',
                    'order' => 6,
                ],
                [
                    'name' => 'طب الأسرة',
                    'order' => 7,
                ],
                [
                    'name' => 'الممارسة السريرية',
                    'order' => 8,
                ],
            ],
            
            // Civil Engineering courses
            'civil' => [
                [
                    'name' => 'مبادئ الهندسة المدنية',
                    'order' => 1,
                ],
                [
                    'name' => 'الرسم الهندسي',
                    'order' => 2,
                ],
                [
                    'name' => 'ميكانيكا المواد',
                    'order' => 3,
                ],
                [
                    'name' => 'تحليل الإنشاءات',
                    'order' => 4,
                ],
                [
                    'name' => 'تصميم الخرسانة المسلحة',
                    'order' => 5,
                ],
                [
                    'name' => 'تصميم المنشآت المعدنية',
                    'order' => 6,
                ],
                [
                    'name' => 'هندسة الطرق',
                    'order' => 7,
                ],
                [
                    'name' => 'إدارة المشاريع الهندسية',
                    'order' => 8,
                ],
            ],
            
            // Default/Others
            'default' => [
                [
                    'name' => 'الوحدة الأولى',
                    'order' => 1,
                ],
                [
                    'name' => 'الوحدة الثانية',
                    'order' => 2,
                ],
                [
                    'name' => 'الوحدة الثالثة',
                    'order' => 3,
                ],
                [
                    'name' => 'الوحدة الرابعة',
                    'order' => 4,
                ],
                [
                    'name' => 'الوحدة الخامسة',
                    'order' => 5,
                ],
                [
                    'name' => 'الوحدة السادسة',
                    'order' => 6,
                ],
                [
                    'name' => 'الوحدة السابعة',
                    'order' => 7,
                ],
                [
                    'name' => 'مراجعة شاملة',
                    'order' => 8,
                ],
            ],
        ];
        
        // Map courses to idea types based on their names or codes
        foreach ($courses as $course) {
            $ideasType = 'default';
            
            // Determine which type of ideas to use based on course name or code
            if (stripos($course->name, 'برمج') !== false || stripos($course->code, 'COMP') !== false) {
                $ideasType = 'programming';
            } elseif (stripos($course->name, 'رياض') !== false || stripos($course->code, 'MATH') !== false) {
                $ideasType = 'math';
            } elseif (stripos($course->name, 'علوم') !== false || stripos($course->code, 'SCI') !== false) {
                $ideasType = 'science';
            } elseif (stripos($course->name, 'فيزياء') !== false || stripos($course->code, 'PHYS') !== false) {
                $ideasType = 'physics';
            } elseif (stripos($course->name, 'كيمياء') !== false || stripos($course->code, 'CHEM') !== false) {
                $ideasType = 'chemistry';
            } elseif (stripos($course->name, 'عرب') !== false || stripos($course->code, 'ARAB') !== false) {
                $ideasType = 'arabic';
            } elseif (stripos($course->name, 'قرآن') !== false || stripos($course->code, 'QURAN') !== false) {
                $ideasType = 'quran';
            } elseif (stripos($course->name, 'طب') !== false || stripos($course->code, 'MED') !== false) {
                $ideasType = 'medical';
            } elseif (stripos($course->name, 'مدني') !== false || stripos($course->code, 'CIVIL') !== false) {
                $ideasType = 'civil';
            }
            
            $ideas = $courseIdeasByType[$ideasType] ?? $courseIdeasByType['default'];
            
            foreach ($ideas as $ideaData) {
                // Select a random instructor
                $instructor = $instructors->random();
                
                // 70% chance that the idea has been explained
                $explained = rand(1, 100) <= 70;
                
                CourseIdea::create([
                    'name' => $ideaData['name'],
                    'order' => $ideaData['order'],
                    'user_id' => $instructor->id,
                    'explained_at' => $explained ? Carbon::now()->subDays(rand(1, 30)) : null,
                    'explained_by' => $explained ? $instructor->id : null,
                    'explained_in_semester_id' => $explained ? $activeSemester->id : null,
                    'course_id' => $course->id,
                ]);
            }
        }
    }
}
