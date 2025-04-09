<?php

namespace Database\Seeders\tenant\Examination;

use App\Enums\QuestionType;
use App\Models\Tenant\Education\CourseIdea;
use App\Models\Tenant\Examination\Question;
use App\Models\Tenant\Users\User;
use Illuminate\Database\Seeder;

class QuestionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all course ideas
        $courseIdeas = CourseIdea::all();
        
        // Get users who can create questions (instructors and moderators)
        $questionCreators = User::whereIn('type', ['instructor', 'moderator'])->get();
        
        if ($courseIdeas->isEmpty() || $questionCreators->isEmpty()) {
            $this->command->error('Please run CourseIdeaSeeder and UsersSeeder first');
            return;
        }
        
        // Questions by course type
        $questionsByCourseType = [
            // Math questions
            'math' => [
                // Multiple choice questions
                'multiple_choice' => [
                    [
                        'name' => 'حاصل ضرب 5 × 7',
                        'text' => 'ما هو حاصل ضرب 5 × 7 ؟',
                        'hardness' => '1',
                        'explanation_text' => 'حاصل ضرب 5 × 7 = 35',
                        'choices' => [
                            ['text' => '35', 'is_correct' => true],
                            ['text' => '30', 'is_correct' => false],
                            ['text' => '40', 'is_correct' => false],
                            ['text' => '25', 'is_correct' => false],
                        ]
                    ],
                    [
                        'name' => 'مجموع زوايا المثلث',
                        'text' => 'كم يبلغ مجموع قياسات زوايا المثلث؟',
                        'hardness' => '1',
                        'explanation_text' => 'مجموع قياسات زوايا المثلث يساوي 180 درجة',
                        'choices' => [
                            ['text' => '180 درجة', 'is_correct' => true],
                            ['text' => '90 درجة', 'is_correct' => false],
                            ['text' => '270 درجة', 'is_correct' => false],
                            ['text' => '360 درجة', 'is_correct' => false],
                        ]
                    ],
                    [
                        'name' => 'المعادلة من الدرجة الأولى',
                        'text' => 'ما هي قيمة س في المعادلة: س + 5 = 12؟',
                        'hardness' => '1',
                        'explanation_text' => 'لإيجاد قيمة س، نطرح 5 من الطرفين: س = 12 - 5 = 7',
                        'choices' => [
                            ['text' => '7', 'is_correct' => true],
                            ['text' => '5', 'is_correct' => false],
                            ['text' => '8', 'is_correct' => false],
                            ['text' => '17', 'is_correct' => false],
                        ]
                    ],
                    [
                        'name' => 'معادلة تربيعية',
                        'text' => 'ما هي مجموعة حل المعادلة: س² - 4 = 0؟',
                        'hardness' => '2',
                        'explanation_text' => 'نحل المعادلة: س² = 4، ومنه س = ±2',
                        'choices' => [
                            ['text' => 'س = 2 أو س = -2', 'is_correct' => true],
                            ['text' => 'س = 2 فقط', 'is_correct' => false],
                            ['text' => 'س = 4', 'is_correct' => false],
                            ['text' => 'س = 0', 'is_correct' => false],
                        ]
                    ],
                    [
                        'name' => 'المساحة والمحيط',
                        'text' => 'مستطيل طوله 6 سم وعرضه 4 سم. ما هو محيطه؟',
                        'hardness' => '1',
                        'explanation_text' => 'محيط المستطيل = 2(الطول + العرض) = 2(6 + 4) = 2(10) = 20 سم',
                        'choices' => [
                            ['text' => '20 سم', 'is_correct' => true],
                            ['text' => '24 سم', 'is_correct' => false],
                            ['text' => '10 سم', 'is_correct' => false],
                            ['text' => '14 سم', 'is_correct' => false],
                        ]
                    ],
                ],
                // True/False questions
                'true_false' => [
                    [
                        'name' => 'جمع الأعداد النسبية',
                        'text' => 'مجموع أي عددين نسبيين موجبين هو عدد نسبي موجب',
                        'hardness' => '1',
                        'explanation_text' => 'نعم، جمع أي عددين موجبين ينتج دائماً قيمة موجبة',
                        'choices' => [
                            ['text' => 'صح', 'is_correct' => true],
                            ['text' => 'خطأ', 'is_correct' => false],
                        ]
                    ],
                    [
                        'name' => 'نظرية فيثاغورس',
                        'text' => 'حسب نظرية فيثاغورس، مربع طول الوتر في المثلث القائم يساوي مجموع مربعي طولي الضلعين الآخرين',
                        'hardness' => '2',
                        'explanation_text' => 'نعم، هذا هو نص نظرية فيثاغورس',
                        'choices' => [
                            ['text' => 'صح', 'is_correct' => true],
                            ['text' => 'خطأ', 'is_correct' => false],
                        ]
                    ],
                ],
                // Essay questions
                'essay' => [
                    [
                        'name' => 'حل المعادلات التربيعية',
                        'text' => 'اشرح طريقة حل المعادلات التربيعية باستخدام القانون العام وأعط مثالاً',
                        'hardness' => '3',
                        'explanation_text' => 'يتم حل المعادلة التربيعية بالصيغة العامة ax² + bx + c = 0 باستخدام القانون: س = (-ب ± √(ب² - 4أج)) ÷ (2أ)',
                        'extra_info' => [
                            'keywords' => ['قانون', 'تربيعية', 'جذر', 'معامل', 'مميز', 'حل']
                        ]
                    ],
                ]
            ],
            
            // Physics questions
            'physics' => [
                // Multiple choice questions
                'multiple_choice' => [
                    [
                        'name' => 'قانون نيوتن الثاني',
                        'text' => 'ينص قانون نيوتن الثاني على أن:',
                        'hardness' => '2',
                        'explanation_text' => 'قانون نيوتن الثاني ينص على أن القوة تساوي كتلة الجسم مضروبة في تسارعه (ق = ك × ت)',
                        'choices' => [
                            ['text' => 'القوة = الكتلة × التسارع', 'is_correct' => true],
                            ['text' => 'القوة = الكتلة ÷ التسارع', 'is_correct' => false],
                            ['text' => 'القوة = الكتلة + التسارع', 'is_correct' => false],
                            ['text' => 'القوة = الكتلة - التسارع', 'is_correct' => false],
                        ]
                    ],
                    [
                        'name' => 'وحدة قياس القوة',
                        'text' => 'ما هي وحدة قياس القوة في النظام الدولي للوحدات (SI)؟',
                        'hardness' => '1',
                        'explanation_text' => 'وحدة قياس القوة في النظام الدولي هي النيوتن (نيوتن = كجم × م/ث²)',
                        'choices' => [
                            ['text' => 'نيوتن', 'is_correct' => true],
                            ['text' => 'جول', 'is_correct' => false],
                            ['text' => 'واط', 'is_correct' => false],
                            ['text' => 'باسكال', 'is_correct' => false],
                        ]
                    ],
                ],
                // True/False questions
                'true_false' => [
                    [
                        'name' => 'قانون حفظ الطاقة',
                        'text' => 'ينص قانون حفظ الطاقة على أن الطاقة لا تفنى ولا تستحدث من عدم، ولكن تتحول من صورة إلى أخرى',
                        'hardness' => '1',
                        'explanation_text' => 'نعم، هذا هو نص قانون حفظ الطاقة',
                        'choices' => [
                            ['text' => 'صح', 'is_correct' => true],
                            ['text' => 'خطأ', 'is_correct' => false],
                        ]
                    ],
                ],
                // Essay questions
                'essay' => [
                    [
                        'name' => 'الحركة التوافقية البسيطة',
                        'text' => 'وضح المقصود بالحركة التوافقية البسيطة، واذكر ثلاثة أمثلة عليها من الحياة اليومية',
                        'hardness' => '3',
                        'explanation_text' => 'الحركة التوافقية البسيطة هي حركة دورية يتناسب فيها التسارع طردياً مع الإزاحة وفي اتجاه معاكس لها',
                        'extra_info' => [
                            'keywords' => ['حركة', 'توافقية', 'زنبرك', 'بندول', 'تردد', 'دورية']
                        ]
                    ],
                ]
            ],
            
            // Computer Science questions
            'programming' => [
                // Multiple choice questions
                'multiple_choice' => [
                    [
                        'name' => 'هياكل البيانات',
                        'text' => 'أي من هياكل البيانات التالية تستخدم مبدأ الوارد أولاً صادر أولاً (FIFO)؟',
                        'hardness' => '2',
                        'explanation_text' => 'الطابور (Queue) هو هيكل البيانات الذي يعمل بمبدأ الوارد أولاً صادر أولاً (FIFO)',
                        'choices' => [
                            ['text' => 'الطابور (Queue)', 'is_correct' => true],
                            ['text' => 'المكدس (Stack)', 'is_correct' => false],
                            ['text' => 'الشجرة الثنائية (Binary Tree)', 'is_correct' => false],
                            ['text' => 'القائمة المتسلسلة (Linked List)', 'is_correct' => false],
                        ]
                    ],
                    [
                        'name' => 'أنواع البيانات',
                        'text' => 'أي من التالي ليس من أنواع البيانات الأساسية في معظم لغات البرمجة؟',
                        'hardness' => '1',
                        'explanation_text' => 'القائمة (List) ليست نوع بيانات أساسي، بل هي هيكل بيانات مركب',
                        'choices' => [
                            ['text' => 'القائمة (List)', 'is_correct' => true],
                            ['text' => 'الصحيح (Integer)', 'is_correct' => false],
                            ['text' => 'المنطقي (Boolean)', 'is_correct' => false],
                            ['text' => 'الحرف (Character)', 'is_correct' => false],
                        ]
                    ],
                ],
                // True/False questions
                'true_false' => [
                    [
                        'name' => 'البرمجة الشيئية',
                        'text' => 'الوراثة (Inheritance) هي إحدى خصائص البرمجة الشيئية',
                        'hardness' => '1',
                        'explanation_text' => 'نعم، الوراثة هي إحدى الخصائص الأساسية للبرمجة الشيئية',
                        'choices' => [
                            ['text' => 'صح', 'is_correct' => true],
                            ['text' => 'خطأ', 'is_correct' => false],
                        ]
                    ],
                ],
                // Essay questions
                'essay' => [
                    [
                        'name' => 'الخوارزميات',
                        'text' => 'اشرح خوارزمية البحث الثنائي وحلل تعقيدها الزمني',
                        'hardness' => '3',
                        'explanation_text' => 'البحث الثنائي هو خوارزمية تعمل على مصفوفة مرتبة وتقسم المصفوفة إلى نصفين في كل خطوة',
                        'extra_info' => [
                            'keywords' => ['بحث', 'ثنائي', 'لوغاريتمي', 'تعقيد', 'خوارزمية', 'مرتبة']
                        ]
                    ],
                ]
            ],
            
            // Chemistry questions
            'chemistry' => [
                // Multiple choice questions
                'multiple_choice' => [
                    [
                        'name' => 'الجدول الدوري',
                        'text' => 'ما هو العنصر الذي يقع في المجموعة 1 والدورة 3 في الجدول الدوري؟',
                        'hardness' => '2',
                        'explanation_text' => 'العنصر الذي يقع في المجموعة 1 (الفلزات القلوية) والدورة 3 هو الصوديوم (Na)',
                        'choices' => [
                            ['text' => 'الصوديوم (Na)', 'is_correct' => true],
                            ['text' => 'البوتاسيوم (K)', 'is_correct' => false],
                            ['text' => 'الليثيوم (Li)', 'is_correct' => false],
                            ['text' => 'المغنيسيوم (Mg)', 'is_correct' => false],
                        ]
                    ],
                ],
                // True/False questions
                'true_false' => [
                    [
                        'name' => 'الروابط الكيميائية',
                        'text' => 'الرابطة الأيونية تتكون بين فلز ولا فلز',
                        'hardness' => '1',
                        'explanation_text' => 'صحيح، الرابطة الأيونية تتكون بين فلز (يفقد إلكترونات) ولا فلز (يكتسب إلكترونات)',
                        'choices' => [
                            ['text' => 'صح', 'is_correct' => true],
                            ['text' => 'خطأ', 'is_correct' => false],
                        ]
                    ],
                ],
            ],
            
            // Arabic Language questions
            'arabic' => [
                // Multiple choice questions
                'multiple_choice' => [
                    [
                        'name' => 'الفاعل',
                        'text' => 'ما هو الفاعل في الجملة: "كتب الطالبُ الدرسَ"؟',
                        'hardness' => '1',
                        'explanation_text' => 'الفاعل هو من قام بالفعل، وهنا "الطالبُ" هو من قام بفعل الكتابة',
                        'choices' => [
                            ['text' => 'الطالبُ', 'is_correct' => true],
                            ['text' => 'الدرسَ', 'is_correct' => false],
                            ['text' => 'كتب', 'is_correct' => false],
                            ['text' => 'لا يوجد فاعل', 'is_correct' => false],
                        ]
                    ],
                ],
                // Essay questions
                'essay' => [
                    [
                        'name' => 'البلاغة العربية',
                        'text' => 'اشرح ثلاثة أنواع من المحسنات البديعية مع ذكر أمثلة عليها',
                        'hardness' => '3',
                        'explanation_text' => 'المحسنات البديعية تشمل الجناس، الطباق، السجع، وغيرها من الأساليب البلاغية التي تضفي جمالاً على النص',
                        'extra_info' => [
                            'keywords' => ['بديع', 'جناس', 'طباق', 'سجع', 'مقابلة', 'توازي']
                        ]
                    ],
                ]
            ],
            
            // Quran studies
            'quran' => [
                // Multiple choice questions
                'multiple_choice' => [
                    [
                        'name' => 'أحكام التجويد',
                        'text' => 'ما هو حكم النون الساكنة إذا جاء بعدها حرف الباء؟',
                        'hardness' => '2',
                        'explanation_text' => 'حكم النون الساكنة إذا جاء بعدها حرف الباء هو الإقلاب، حيث تقلب النون الساكنة ميماً مخفاة',
                        'choices' => [
                            ['text' => 'الإقلاب', 'is_correct' => true],
                            ['text' => 'الإظهار', 'is_correct' => false],
                            ['text' => 'الإدغام', 'is_correct' => false],
                            ['text' => 'الإخفاء', 'is_correct' => false],
                        ]
                    ],
                ],
                // True/False questions
                'true_false' => [
                    [
                        'name' => 'المدود',
                        'text' => 'المد المتصل هو أن يأتي حرف المد وبعده همزة في كلمة واحدة',
                        'hardness' => '2',
                        'explanation_text' => 'نعم، المد المتصل هو أن يأتي حرف المد (الألف، الواو، الياء) وبعده همزة في كلمة واحدة، مثل: جاء، سوء، جيء',
                        'choices' => [
                            ['text' => 'صح', 'is_correct' => true],
                            ['text' => 'خطأ', 'is_correct' => false],
                        ]
                    ],
                ],
            ],
            
            // Default questions for other courses
            'default' => [
                // Multiple choice questions
                'multiple_choice' => [
                    [
                        'name' => 'سؤال عام',
                        'text' => 'أي من العبارات التالية صحيحة؟',
                        'hardness' => '1',
                        'explanation_text' => 'الإجابة الصحيحة هي الخيار الأول',
                        'choices' => [
                            ['text' => 'الخيار الأول', 'is_correct' => true],
                            ['text' => 'الخيار الثاني', 'is_correct' => false],
                            ['text' => 'الخيار الثالث', 'is_correct' => false],
                            ['text' => 'الخيار الرابع', 'is_correct' => false],
                        ]
                    ],
                ],
                // True/False questions
                'true_false' => [
                    [
                        'name' => 'صح أو خطأ',
                        'text' => 'هذه العبارة صحيحة',
                        'hardness' => '1',
                        'explanation_text' => 'نعم، هذه العبارة صحيحة',
                        'choices' => [
                            ['text' => 'صح', 'is_correct' => true],
                            ['text' => 'خطأ', 'is_correct' => false],
                        ]
                    ],
                ],
                // Essay questions
                'essay' => [
                    [
                        'name' => 'سؤال مقالي',
                        'text' => 'اكتب عن موضوع مهم في هذا المقرر',
                        'hardness' => '2',
                        'explanation_text' => 'يجب أن تتضمن الإجابة الجوانب الرئيسية للموضوع',
                        'extra_info' => [
                            'keywords' => ['مهم', 'أساسي', 'جوانب', 'تحليل', 'شرح']
                        ]
                    ],
                ]
            ],
        ];
        
        // Create questions
        foreach ($courseIdeas as $courseIdea) {
            // Determine course type based on course name or idea name
            $courseType = $this->determineCourseType($courseIdea);
            
            // Get question templates for this course type
            $questionTemplates = $questionsByCourseType[$courseType] ?? $questionsByCourseType['default'];
            
            // Create multiple choice questions
            if (isset($questionTemplates['multiple_choice'])) {
                foreach ($questionTemplates['multiple_choice'] as $template) {
                    // Select a random creator
                    $creator = $questionCreators->random();
                    
                    // Create the question
                    $question = Question::create([
                        'name' => $template['name'],
                        'text' => $template['text'],
                        'hardness' => $template['hardness'],
                        'explanation_text' => $template['explanation_text'],
                        'course_idea_id' => $courseIdea->id,
                        'user_id' => $creator->id,
                        'type' => QuestionType::MultipleChoice->value,
                        'extra_info' => $template['extra_info'] ?? null,
                    ]);
                    
                    // Create choices for multiple choice questions
                    if (isset($template['choices'])) {
                        $order = 1;
                        foreach ($template['choices'] as $choiceData) {
                            $question->choices()->create([
                                'text' => $choiceData['text'],
                                'is_correct' => $choiceData['is_correct'],
                                'order' => $order++,
                            ]);
                        }
                    }
                }
            }
            
            // Create true/false questions
            if (isset($questionTemplates['true_false'])) {
                foreach ($questionTemplates['true_false'] as $template) {
                    // Select a random creator
                    $creator = $questionCreators->random();
                    
                    // Create the question
                    $question = Question::create([
                        'name' => $template['name'],
                        'text' => $template['text'],
                        'hardness' => $template['hardness'],
                        'explanation_text' => $template['explanation_text'],
                        'course_idea_id' => $courseIdea->id,
                        'user_id' => $creator->id,
                        'type' => QuestionType::TrueFalse->value,
                        'extra_info' => $template['extra_info'] ?? null,
                    ]);
                    
                    // Create choices for true/false questions
                    if (isset($template['choices'])) {
                        $order = 1;
                        foreach ($template['choices'] as $choiceData) {
                            $question->choices()->create([
                                'text' => $choiceData['text'],
                                'is_correct' => $choiceData['is_correct'],
                                'order' => $order++,
                            ]);
                        }
                    }
                }
            }
            
            // Create essay questions
            if (isset($questionTemplates['essay'])) {
                foreach ($questionTemplates['essay'] as $template) {
                    // Select a random creator
                    $creator = $questionCreators->random();
                    
                    // Create the question
                    Question::create([
                        'name' => $template['name'],
                        'text' => $template['text'],
                        'hardness' => $template['hardness'],
                        'explanation_text' => $template['explanation_text'],
                        'course_idea_id' => $courseIdea->id,
                        'user_id' => $creator->id,
                        'type' => QuestionType::KeywordsEssay->value,
                        'extra_info' => $template['extra_info'] ?? null,
                    ]);
                }
            }
        }
    }
    
    /**
     * Determine the course type based on the course idea
     */
    private function determineCourseType(CourseIdea $courseIdea): string
    {
        $courseName = strtolower($courseIdea->course->name ?? '');
        $courseCode = strtolower($courseIdea->course->code ?? '');
        
        if (str_contains($courseName, 'رياض') || str_contains($courseCode, 'math')) {
            return 'math';
        } elseif (str_contains($courseName, 'فيزياء') || str_contains($courseCode, 'phys')) {
            return 'physics';
        } elseif (str_contains($courseName, 'كيمياء') || str_contains($courseCode, 'chem')) {
            return 'chemistry';
        } elseif (str_contains($courseName, 'برمج') || str_contains($courseCode, 'comp')) {
            return 'programming';
        } elseif (str_contains($courseName, 'عرب') || str_contains($courseCode, 'arab')) {
            return 'arabic';
        } elseif (str_contains($courseName, 'قرآن') || str_contains($courseCode, 'quran')) {
            return 'quran';
        }
        
        return 'default';
    }
}
