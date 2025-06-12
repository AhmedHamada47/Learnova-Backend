<?php

return [
    // General
    'name' => 'الاسم',
    'course' => 'المقرر',
    'total_marks' => 'مجموع الدرجات',
    'order' => 'الترتيب',
    'type' => 'النوع',
    'content' => 'المحتوى',
    'course_idea' => 'فكرة المقرر',
    'mark' => 'الدرجة',
    'actions' => 'الإجراءات',
    'delete' => 'حذف',
    'add' => 'إضافة',
    'questions' => 'أسئلة',
    
    // Exam details
    'exam_details' => 'تفاصيل الاختبار',
    'question_number' => 'عدد الأسئلة',
    
    // Exam items
    'current_exam_items' => 'عناصر الاختبار الحالية',
    'no_questions_selected' => 'لم يتم اختيار أي أسئلة بعد',
    'static_question' => 'سؤال ثابت',
    'random_group' => 'مجموعة عشوائية',
    'question_not_found' => 'السؤال غير موجود',
    'group_not_found' => 'المجموعة غير موجودة',
    
    // Adding static questions
    'add_static_question' => 'إضافة سؤال ثابت',
    'select_question' => 'اختر السؤال',
    'question_mark' => 'درجة السؤال',
    'add_question' => 'إضافة سؤال',
    'static_question_added' => 'تم إضافة السؤال الثابت بنجاح',
    'error_adding_question' => 'خطأ في إضافة السؤال',
    
    // Adding random question groups
    'add_random_question_group' => 'إضافة مجموعة أسئلة عشوائية',
    'add_random_question_groups' => 'إضافة مجموعات أسئلة عشوائية',
    'hardness_level' => 'مستوى الصعوبة',
    'easy' => 'سهل',
    'medium' => 'متوسط',
    'hard' => 'صعب',
    'question_count' => 'عدد الأسئلة',
    'mark_per_question' => 'درجة لكل سؤال',
    'add_random_group' => 'إضافة مجموعة عشوائية',
    'random_group_added' => 'تم إضافة مجموعة الأسئلة العشوائية بنجاح',
    'error_adding_random_group' => 'خطأ في إضافة مجموعة الأسئلة العشوائية',
    'not_enough_questions' => 'عدد الأسئلة غير كافي',
    'available_questions_count' => 'يوجد فقط :available سؤال متاح، ولكنك طلبت :requested',
    
    // Actions
    'delete_item_warning' => 'هل أنت متأكد من حذف هذا العنصر؟ لا يمكن التراجع عن هذا الإجراء.',
    'error_deleting_item' => 'خطأ في حذف العنصر',
    'item_deleted_successfully' => 'تم حذف العنصر بنجاح',
    'items_reordered' => 'تم إعادة ترتيب العناصر بنجاح',
    
    // Summary
    'summary' => 'الملخص',
    'total_items' => 'إجمالي العناصر',
    'total_questions' => 'إجمالي الأسئلة',
    
    // Page title
    'manage_exam_items_for' => 'إدارة عناصر الاختبار لـ: :exam',
    
    // API messages for get_questions endpoint
    'api' => [
        'exam' => [
            'unauthorized' => 'غير مصرح لك بالدخول إلى هذا الاختبار',
            'not_available' => 'هذا الاختبار غير متاح للدخول في الوقت الحالي',
            'questions_retrieved' => 'تم استرجاع أسئلة الاختبار بنجاح',
            'questions_error' => 'حدث خطأ أثناء استرجاع أسئلة الاختبار',
            'session_created' => 'تم إنشاء جلسة الاختبار بنجاح',
            'session_error' => 'فشل في إنشاء جلسة الاختبار',
        ],
        'submit_answer' => [
            'success' => 'تم إرسال الإجابة بنجاح',
            'unauthorized' => 'غير مصرح لك بإرسال هذه الإجابة',
            'invalid_status' => 'لا يمكن إرسال الإجابة في الوقت الحالي. الاختبار غير قيد التنفيذ',
            'already_answered' => 'تم الإجابة على هذا السؤال مسبقاً',
            'time_expired' => 'انتهى وقت الاختبار',
            'validation_failed' => 'فشل في التحقق من الإجابة',
            'marking_failed' => 'فشل في تقييم الإجابة',
            'error' => 'حدث خطأ أثناء إرسال الإجابة',
            'validation' => [
                'choice_required' => 'يرجى اختيار إجابة',
                'choice_invalid' => 'تنسيق الإجابة المختارة غير صحيح',
                'choice_positive' => 'يجب أن يكون اختيار الإجابة رقم موجب',
                'choice_not_found' => 'لم يتم العثور على الإجابة المختارة لهذا السؤال',
                'text_required' => 'يرجى تقديم نص الإجابة',
                'text_invalid' => 'يجب أن يكون نص الإجابة نصاً صحيحاً',
                'text_min_length' => 'يجب أن يكون نص الإجابة على الأقل 10 أحرف',
                'text_max_length' => 'لا يمكن أن يتجاوز نص الإجابة 5000 حرف',
            ],
            'feedback' => [
                'correct' => 'إجابة صحيحة!',
                'incorrect' => 'إجابة خاطئة',
                'partial' => 'إجابة صحيحة جزئياً (:percentage%)',
                'invalid_choice' => 'الخيار المحدد غير صحيح لهذا السؤال',
            ],
            'format' => [
                'multiple_choice' => 'التنسيق المطلوب: {"choice_id": رقم}',
                'true_false' => 'التنسيق المطلوب: {"choice_id": رقم}',
                'keywords_essay' => 'التنسيق المطلوب: {"text": "نص إجابتك"}',
            ],
            'attributes' => [
                'choice' => 'خيار الإجابة',
                'text' => 'نص الإجابة',
            ],
        ],
        'finish_exam' => [
            'success' => 'تم إنهاء الاختبار بنجاح',
            'unauthorized' => 'غير مصرح لك بإنهاء هذا الاختبار',
            'invalid_status' => 'لا يمكن إنهاء الاختبار في الوقت الحالي. الاختبار غير قيد التنفيذ',
            'already_finished' => 'تم إنهاء هذا الاختبار مسبقاً',
            'error' => 'حدث خطأ أثناء إنهاء الاختبار',
        ],
    ],
];