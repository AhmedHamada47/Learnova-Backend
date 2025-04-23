<?php

return [
    // Question resource labels
    'question_bank' => 'بنك الأسئلة',
    'question' => 'سؤال',
    'questions' => 'أسئلة',
    'add_question' => 'إضافة سؤال',
    'edit_question' => 'تعديل سؤال',
    'view_question' => 'عرض سؤال',
    'delete_question' => 'حذف سؤال',
    
    // Question types
    'type' => 'نوع السؤال',
    'type_selection' => 'اختر نوع السؤال',
    'type_info' => 'معلومات نوع السؤال',
    'multiple_choice' => 'اختيار من متعدد',
    'true_false' => 'صح/خطأ',
    'keywords_essay' => 'مقال بكلمات مفتاحية',
    
    // Question type descriptions
    'multiple_choice_desc' => 'سؤال بخيارات متعددة حيث يمكن أن تكون إجابة واحدة أو أكثر صحيحة.',
    'true_false_desc' => 'سؤال بإجابتين محتملتين فقط: صح أو خطأ.',
    'keywords_essay_desc' => 'سؤال مفتوح تقيم الإجابات فيه بناءً على وجود كلمات مفتاحية محددة.',
    
    // Question fields
    'basic_info' => 'المعلومات الأساسية',
    'name' => 'عنوان السؤال',
    'text' => 'نص السؤال',
    'hardness' => 'مستوى الصعوبة',
    'easy' => 'سهل',
    'medium' => 'متوسط',
    'hard' => 'صعب',
    'course_idea' => 'جزء الدراسة',
    'idea_name' => 'اسم جزء الدراسة',
    'course' => 'المادة',
    'explanation' => 'الشرح',
    'explanation_help' => 'قدّم شرحًا للإجابة الصحيحة. سيتم عرض هذا للطلاب بعد إجابتهم على السؤال.',
    'image' => 'صورة السؤال',
    
    // Multiple choice options
    'multiple_choice_options' => 'خيارات الإجابة',
    'options' => 'الخيارات',
    'choices' => 'خيارات الإجابة',
    'choice_text' => 'نص الخيار',
    'is_correct' => 'إجابة صحيحة',
    'correct_answer_required' => 'يجب تحديد خيار واحد على الأقل كإجابة صحيحة',
    'one_correct_answer_required' => 'يجب تحديد إجابة صحيحة واحدة فقط',
    'only_one_correct_answer' => 'لا يمكنك تحديد أكثر من إجابة صحيحة واحدة',
    
    // True/False options
    'true_false_options' => 'خيار صح/خطأ',
    'correct_answer' => 'الإجابة الصحيحة',
    'true' => 'صح',
    'false' => 'خطأ',
    
    // Keywords essay options
    'keywords_essay_options' => 'كلمات مفتاحية للمقال',
    'keywords' => 'الكلمات المفتاحية',
    'keywords_help' => 'أضف كلمات مفتاحية يجب أن تكون موجودة في إجابة الطالب لتعتبر صحيحة. اضغط على Enter بعد كل كلمة مفتاحية.',
    
    // Validation messages
    'validation' => [
        'type_required' => 'يرجى اختيار نوع السؤال',
        'name_required' => 'عنوان السؤال مطلوب',
        'text_required' => 'نص السؤال مطلوب',
        'hardness_required' => 'مستوى الصعوبة مطلوب',
        'course_idea_required' => 'جزء الدراسة مطلوب',
        'choices_required' => 'مطلوب خياران على الأقل لأسئلة الاختيار من متعدد',
        'correct_choice_required' => 'يجب تحديد خيار واحد على الأقل كإجابة صحيحة',
        'tf_correct_answer_required' => 'يرجى تحديد الإجابة الصحيحة (صح أو خطأ)',
        'keywords_required' => 'مطلوب كلمة مفتاحية واحدة على الأقل لأسئلة المقال',
    ],
    
    // Success messages
    'success' => [
        'created' => 'تم إنشاء السؤال بنجاح',
        'updated' => 'تم تحديث السؤال بنجاح',
        'deleted' => 'تم حذف السؤال بنجاح',
    ],
];
