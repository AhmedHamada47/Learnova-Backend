<?php

namespace Database\Seeders\Tenant;

use App\Enums\CourseMaterialType;
use App\Enums\UserType;
use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\CourseIdea;
use App\Models\Tenant\Education\CourseMaterial;
use App\Models\Tenant\Users\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class CourseMaterialSeeder extends Seeder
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
            $instructors = User::limit(5)->get();
        }
        
        // Get all course ideas
        $courseIdeas = CourseIdea::all()->groupBy('course_id');
        
        // Get all courses
        $courses = Course::all();
        
        // Sample materials data for different types
        $materialTypes = [
            CourseMaterialType::Text->value => [
                [
                    'name' => 'ملخص المحاضرة',
                    'description' => 'ملخص شامل للنقاط الرئيسية في المحاضرة',
                    'text' => $this->generateLongArabicText(),
                    'duration_in_seconds' => null,
                    'number_of_pages' => null,
                    'external_url' => null,
                ],
                [
                    'name' => 'ملاحظات إضافية',
                    'description' => 'ملاحظات وتوضيحات إضافية للطلاب',
                    'text' => $this->generateLongArabicText(),
                    'duration_in_seconds' => null,
                    'number_of_pages' => null,
                    'external_url' => null,
                ],
                [
                    'name' => 'أسئلة للمراجعة',
                    'description' => 'مجموعة من الأسئلة لمساعدة الطلاب على مراجعة المادة',
                    'text' => $this->generateArabicQuestions(),
                    'duration_in_seconds' => null,
                    'number_of_pages' => null,
                    'external_url' => null,
                ],
            ],
            CourseMaterialType::YoutubeVideo->value => [
                [
                    'name' => 'شرح فيديو للمحاضرة',
                    'description' => 'فيديو توضيحي يشرح المفاهيم الأساسية للدرس',
                    'text' => null,
                    'duration_in_seconds' => rand(600, 3600), // 10-60 minutes
                    'number_of_pages' => null,
                    'external_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                ],
                [
                    'name' => 'فيديو تطبيقي',
                    'description' => 'فيديو يوضح التطبيقات العملية للمفاهيم النظرية',
                    'text' => null,
                    'duration_in_seconds' => rand(600, 1800), // 10-30 minutes
                    'number_of_pages' => null,
                    'external_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                ],
            ],
            CourseMaterialType::Pdf->value => [
                [
                    'name' => 'ملف المحاضرة',
                    'description' => 'ملف PDF يحتوي على المحاضرة كاملة',
                    'text' => null,
                    'duration_in_seconds' => null,
                    'number_of_pages' => rand(10, 50),
                    'external_url' => null,
                ],
                [
                    'name' => 'مذكرة تدريبات',
                    'description' => 'ملف PDF يحتوي على تدريبات وتمارين',
                    'text' => null,
                    'duration_in_seconds' => null,
                    'number_of_pages' => rand(5, 20),
                    'external_url' => null,
                ],
                [
                    'name' => 'المراجع والمصادر',
                    'description' => 'قائمة بالمراجع والمصادر الإضافية للاطلاع',
                    'text' => null,
                    'duration_in_seconds' => null,
                    'number_of_pages' => rand(1, 5),
                    'external_url' => null,
                ],
            ],
            CourseMaterialType::Audio->value => [
                [
                    'name' => 'تسجيل صوتي للمحاضرة',
                    'description' => 'تسجيل صوتي كامل للمحاضرة',
                    'text' => null,
                    'duration_in_seconds' => rand(1800, 5400), // 30-90 minutes
                    'number_of_pages' => null,
                    'external_url' => null,
                ],
                [
                    'name' => 'ملخص صوتي',
                    'description' => 'ملخص صوتي للنقاط الرئيسية في المحاضرة',
                    'text' => null,
                    'duration_in_seconds' => rand(600, 1200), // 10-20 minutes
                    'number_of_pages' => null,
                    'external_url' => null,
                ],
            ],
            CourseMaterialType::Image->value => [
                [
                    'name' => 'رسم توضيحي',
                    'description' => 'صورة توضيحية للمفاهيم الرئيسية',
                    'text' => null,
                    'duration_in_seconds' => null,
                    'number_of_pages' => null,
                    'external_url' => null,
                ],
                [
                    'name' => 'خريطة مفاهيم',
                    'description' => 'خريطة ذهنية توضح العلاقات بين المفاهيم المختلفة',
                    'text' => null,
                    'duration_in_seconds' => null,
                    'number_of_pages' => null,
                    'external_url' => null,
                ],
                [
                    'name' => 'ملخص مرئي',
                    'description' => 'ملخص مرئي للمحاضرة على شكل انفوجرافيك',
                    'text' => null,
                    'duration_in_seconds' => null,
                    'number_of_pages' => null,
                    'external_url' => null,
                ],
            ],
        ];
        
        foreach ($courses as $course) {
            // Get this course's ideas
            $ideas = $courseIdeas[$course->id] ?? collect([]);
            
            if ($ideas->isEmpty()) {
                continue;
            }
            
            // Create 3-6 materials per course
            $numMaterials = rand(3, 6);
            
            for ($i = 0; $i < $numMaterials; $i++) {
                // Pick a random material type
                $materialType = array_rand($materialTypes);
                
                // Pick a random material template from that type
                $materialTemplate = $materialTypes[$materialType][array_rand($materialTypes[$materialType])];
                
                // Pick a random course idea to associate with this material
                $courseIdea = $ideas->random();
                
                // Pick a random instructor
                $instructor = $instructors->random();
                
                CourseMaterial::create([
                    'name' => $materialTemplate['name'],
                    'type' => $materialType,
                    'description' => $materialTemplate['description'],
                    'text' => $materialTemplate['text'],
                    'duration_in_seconds' => $materialTemplate['duration_in_seconds'],
                    'number_of_pages' => $materialTemplate['number_of_pages'],
                    'external_url' => $materialTemplate['external_url'],
                    'user_id' => $instructor->id,
                    'course_id' => $course->id,
                    'course_idea_id' => $courseIdea->id,
                ]);
            }
        }
    }
    
    /**
     * Generate a long Arabic text for text-based materials
     */
    private function generateLongArabicText(): string
    {
        $paragraphs = [
            'تعتبر المعرفة من أهم العوامل التي تساعد على تطوير المجتمعات وتقدمها. ومن خلال التعليم المستمر والبحث العلمي، يمكن للإنسان أن يرتقي بمستواه الفكري والعلمي. وقد أكدت الدراسات الحديثة أن المجتمعات التي تهتم بالتعليم والبحث العلمي هي الأكثر تقدماً في مختلف المجالات.',
            
            'إن التطور التكنولوجي الذي نشهده في العصر الحديث قد أحدث ثورة كبيرة في مجال التعليم. فقد أصبح بإمكان الطلاب الاستفادة من مصادر المعرفة المختلفة عبر الإنترنت والتطبيقات الإلكترونية. وهذا بدوره يساهم في توسيع مداركهم وتنمية قدراتهم العلمية والفكرية.',
            
            'تلعب التمارين والتدريبات العملية دوراً مهماً في ترسيخ المفاهيم النظرية لدى الطلاب. ومن خلال التطبيق العملي للمعلومات النظرية، يمكن للطالب أن يستوعب المادة العلمية بشكل أفضل ويتمكن من تطبيقها في حياته العملية.',
            
            'إن الهدف الأساسي من التعليم هو تنمية مهارات التفكير النقدي والإبداعي لدى الطلاب. فالطالب الذي يمتلك هذه المهارات يكون قادراً على مواجهة التحديات المختلفة وإيجاد حلول إبداعية للمشكلات التي تواجهه في حياته العملية.',
            
            'تعتبر القراءة من أهم الوسائل التي تساعد على تنمية المهارات اللغوية والفكرية لدى الطلاب. فمن خلال القراءة المستمرة، يمكن للطالب أن يوسع مداركه ويتعرف على ثقافات وعلوم مختلفة. كما أن القراءة تساعد على تنمية مهارات التفكير النقدي والتحليلي.',
            
            'إن التعاون والعمل الجماعي من القيم المهمة التي يجب غرسها في نفوس الطلاب. فمن خلال العمل الجماعي، يتعلم الطلاب مهارات التواصل والتفاوض وحل النزاعات. كما أن العمل الجماعي يساعد على تبادل الخبرات والمعارف بين الطلاب وتعزيز روح الفريق.',
            
            'يلعب المعلم دوراً محورياً في العملية التعليمية، فهو المرشد والموجه للطلاب. ومن خلال أساليب التدريس المتنوعة والمبتكرة، يمكن للمعلم أن يحفز الطلاب على التعلم ويجعل العملية التعليمية أكثر متعة وفاعلية.',
            
            'إن تعزيز ثقة الطالب بنفسه وقدراته من العوامل المهمة التي تساعد على نجاحه في الدراسة والحياة بشكل عام. فالطالب الذي يثق بقدراته يكون أكثر استعداداً لمواجهة التحديات والصعوبات التي قد تواجهه في مسيرته التعليمية.',
        ];
        
        // Randomly select 4-6 paragraphs
        shuffle($paragraphs);
        $selectedParagraphs = array_slice($paragraphs, 0, rand(4, 6));
        
        return implode("\n\n", $selectedParagraphs);
    }
    
    /**
     * Generate Arabic questions for review materials
     */
    private function generateArabicQuestions(): string
    {
        $questions = [
            '1. ما هي المفاهيم الأساسية التي تم شرحها في هذه الوحدة؟',
            '2. اشرح بالتفصيل كيفية تطبيق النظريات المذكورة في سياقات عملية.',
            '3. قارن بين المفهومين الرئيسيين اللذين تمت مناقشتهما في المحاضرة.',
            '4. ما هي العلاقة بين المفاهيم المختلفة التي تم تناولها؟',
            '5. كيف يمكن توظيف هذه المعارف في حل المشكلات العملية؟',
            '6. ناقش التحديات التي قد تواجه تطبيق هذه النظريات في الواقع.',
            '7. اقترح طرقًا مبتكرة لتطوير الأفكار المطروحة في المحاضرة.',
            '8. لخص النقاط الرئيسية التي تناولتها الوحدة بأسلوبك الخاص.',
            '9. ما هي الجوانب التي تحتاج إلى مزيد من البحث والدراسة؟',
            '10. كيف ترتبط هذه الوحدة بالوحدات السابقة والمفاهيم التي تم دراستها؟',
        ];
        
        // Randomly select 5-8 questions
        shuffle($questions);
        $selectedQuestions = array_slice($questions, 0, rand(5, 8));
        
        return implode("\n\n", $selectedQuestions);
    }
}
