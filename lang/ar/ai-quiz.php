<?php

return [
    'navigation' => [
        'quiz_recommendations' => 'توصيات الاختبارات',
    ],
    
    'labels' => [
        'quiz_recommendation' => 'توصية اختبار',
        'quiz_recommendations' => 'توصيات الاختبارات',
        'recommendation_id' => 'معرف التوصية',
        'student' => 'الطالب',
        'course' => 'المقرر',
        'questions' => 'الأسئلة',
        'questions_count' => 'أسئلة',
        'difficulty' => 'الصعوبة',
        'purpose' => 'الغرض',
        'accuracy' => 'الدقة',
        'created' => 'تم الإنشاء',
        'completed' => 'مكتمل',
        'pending' => 'في الانتظار',
        'focus_areas' => 'مجالات التركيز',
        'reasoning' => 'المنطق الذكي',
        'estimated_time' => 'الوقت المقدر',
    ],
    
    'actions' => [
        'refresh' => 'تحديث',
        'view_analytics' => 'عرض التحليلات',
        'view_details' => 'عرض التفاصيل',
        'view_questions' => 'عرض الأسئلة',
        'explanation' => 'الشرح',
        'regenerate' => 'إعادة توليد',
        'close' => 'إغلاق',
        'generate_new' => 'توليد جديد',
        'export_selected' => 'تصدير المحدد',
        'delete_selected' => 'حذف المحدد',
        'export_all' => 'تصدير الكل',
    ],
    
    'form' => [
        'student' => 'الطالب',
        'course' => 'المقرر',
        'question_count' => 'عدد الأسئلة',
        'difficulty_preference' => 'تفضيل الصعوبة',
        'purpose' => 'الغرض',
    ],
    
    'status' => [
        'completed' => 'مكتمل',
        'pending' => 'في الانتظار',
    ],
    
    'difficulty' => [
        'easy' => 'سهل',
        'medium' => 'متوسط',
        'hard' => 'صعب',
        'mixed' => 'مختلط',
        'adaptive' => 'تكيفي',
    ],
    
    'purpose' => [
        'practice' => 'تدريب',
        'assessment' => 'تقييم',
        'review' => 'مراجعة',
        'challenge' => 'تحدي',
    ],
    
    'messages' => [
        'no_recommendations' => 'لم يتم العثور على توصيات اختبارات',
        'no_recommendations_description' => 'قم بتوليد توصيات للطلاب للبدء.',
    ],
    
    'notifications' => [
        'recommendation_generated' => 'تم توليد التوصية بنجاح',
        'recommendation_generated_body' => 'تم توليد :count أسئلة للطالب :student',
        'generation_failed' => 'فشل في توليد التوصية',
        'generation_failed_body' => 'فشل في توليد توصية الاختبار',
        'recommendation_regenerated' => 'تم إعادة توليد التوصية بنجاح',
        'recommendation_regenerated_body' => 'تم توليد :count أسئلة جديدة',
        'regeneration_failed' => 'فشل في إعادة توليد التوصية',
        'regeneration_failed_body' => 'فشل في إعادة توليد توصية الاختبار',
        'data_refreshed' => 'تم تحديث البيانات بنجاح',
        'explanation_title' => 'شرح التوصية',
        'no_explanation' => 'لا يوجد شرح متاح',
        'no_explanation_body' => 'الشرح غير متوفر لهذه التوصية',
        'recommendations_deleted' => 'تم حذف التوصيات',
        'recommendations_deleted_body' => 'تم حذف :count توصيات بنجاح',
    ],
];
