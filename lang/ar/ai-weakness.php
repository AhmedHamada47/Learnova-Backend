<?php

return [
    'navigation' => [
        'group' => 'رؤى الذكاء الاصطناعي',
        'label' => 'أنماط نقاط الضعف',
        'badge' => 'جديد',
        'weakness_patterns' => 'أنماط نقاط الضعف',
    ],

    'labels' => [
        'weakness_patterns' => 'أنماط نقاط الضعف',
        'analytics' => 'التحليلات',
        'severity_filter' => 'تصفية حسب الخطورة',
        'course_filter' => 'تصفية حسب المقرر',
        'all_severities' => 'جميع مستويات الخطورة',
        'all_courses' => 'جميع المقررات',
        'active_filters' => 'الفلاتر النشطة',
        'severity' => 'الخطورة',
        'course' => 'المقرر',
        'patterns_found' => 'نمط موجود',
        'cluster' => 'المجموعة',
        'students_affected' => 'الطلاب المتأثرون',
        'students' => 'طلاب',
        'identified_at' => 'تم تحديده في',
        'unknown_date' => 'غير معروف',
        'affected_topics' => 'المواضيع المتأثرة',
        'recommendations' => 'التوصيات',
        'flagged' => 'مُعلَّم',
        'pattern_details' => 'تفاصيل النمط',
        'overview' => 'نظرة عامة',
        'severity_distribution' => 'توزيع الخطورة',
        'course_distribution' => 'توزيع المقررات',
        'trend_analysis' => 'تحليل الاتجاه',
        'critical_patterns' => 'الأنماط الحرجة',
        'total_patterns' => 'إجمالي الأنماط',
        'total_students' => 'إجمالي الطلاب المتأثرين',
        'average_severity' => 'متوسط الخطورة',
        'flagged_patterns' => 'الأنماط المُعلَّمة',
    ],

    'severity' => [
        'critical' => 'حرج',
        'high' => 'عالي',
        'moderate' => 'متوسط',
        'low' => 'منخفض',
    ],

    'actions' => [
        'identify_new_patterns' => 'تحديد أنماط جديدة',
        'refresh' => 'تحديث البيانات',
        'view_analytics' => 'عرض التحليلات',
        'clear_filters' => 'مسح الفلاتر',
        'export_patterns' => 'تصدير الأنماط',
        'flag_pattern' => 'تعليم النمط',
        'unflag_pattern' => 'إلغاء تعليم النمط',
        'view_details' => 'عرض التفاصيل',
    ],

    'form' => [
        'course' => 'المقرر',
        'all_courses' => 'جميع المقررات',
        'min_students' => 'الحد الأدنى للطلاب',
        'min_students_help' => 'الحد الأدنى لعدد الطلاب المطلوب لتشكيل نمط',
        'severity_threshold' => 'عتبة الخطورة',
        'date_range' => 'نطاق التاريخ',
    ],

    'messages' => [
        'no_patterns' => 'لم يتم العثور على أنماط نقاط ضعف',
        'no_patterns_description' => 'جرب تشغيل تحديد الأنماط لتحليل بيانات أداء الطلاب.',
        'no_patterns_with_filters' => 'لا توجد أنماط تطابق الفلاتر الحالية. جرب تعديل معاييرك.',
        'loading' => 'جاري تحميل أنماط نقاط الضعف...',
        'service_unavailable' => 'خدمة الذكاء الاصطناعي غير متاحة مؤقتاً. عرض البيانات التجريبية.',
    ],

    'notifications' => [
        'service_unavailable' => 'خدمة الذكاء الاصطناعي غير متاحة',
        'data_refreshed' => 'تم تحديث البيانات بنجاح',
        'patterns_identified_success' => 'تم تحديد الأنماط بنجاح',
        'patterns_identified_details' => 'تم العثور على :patterns أنماط تؤثر على :students طالب',
        'identification_failed' => 'فشل في تحديد الأنماط',
        'identification_error' => 'خطأ أثناء تحديد الأنماط',
        'no_patterns_found' => 'لم يتم تحديد أنماط جديدة بالمعايير الحالية',
        'pattern_flagged' => 'تم تعليم النمط للمراجعة',
        'pattern_unflagged' => 'تم إلغاء تعليم النمط',
        'export_started' => 'بدأ التصدير - سيتم إشعارك عند الانتهاء',
    ],

    'analytics' => [
        'title' => 'تحليلات أنماط نقاط الضعف',
        'description' => 'تحليل شامل لأنماط نقاط الضعف واتجاهات الطلاب',
        'loading' => 'جاري تحميل بيانات التحليلات...',
        'no_data' => 'لا توجد بيانات تحليلات متاحة',
        'chart_labels' => [
            'severity_levels' => 'مستويات الخطورة',
            'courses' => 'المقررات',
            'monthly_trends' => 'الاتجاهات الشهرية',
            'student_impact' => 'تأثير الطلاب',
        ],
    ],
];
