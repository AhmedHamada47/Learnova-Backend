<?php

return [
    'singular' => 'سؤال ثابت',
    'plural'   => 'أسئلة ثابتة',
    'resource' => [
        'label' => 'سؤال ثابت',
        'plural_label' => 'أسئلة ثابتة',
    ],
    'fields' => [
        'question' => 'السؤال',
        'question_mark' => 'درجة السؤال',
    ],
    'actions' => [
        'set_question_mark' => 'تعيين درجة السؤال',
        'bulk_set_question_mark' => 'تعيين درجة للأسئلة المحددة',
    ],
    'modals' => [
        'set_question_mark' => [
            'title' => 'تعيين درجة السؤال',
            'label' => 'قيمة الدرجة',
            'submit' => 'حفظ',
            'cancel' => 'إلغاء',
        ],
    ],
    'notifications' => [
        'bulk_update_success' => 'تم تحديث درجة :count سؤال بنجاح',
        'update_success' => 'تم تحديث درجة السؤال بنجاح',
    ],
];