<?php

return [
    'navigation' => [
        'training_management' => 'إدارة التدريب',
    ],
    
    'labels' => [
        'training_session' => 'جلسة تدريب',
        'training_sessions' => 'جلسات التدريب',
        'training_id' => 'معرف التدريب',
        'model_type' => 'نوع النموذج',
        'status' => 'الحالة',
        'accuracy' => 'الدقة',
        'data_points' => 'نقاط البيانات',
        'duration' => 'المدة',
        'started_at' => 'بدأ في',
        'completed_at' => 'اكتمل في',
        'priority' => 'الأولوية',
        'not_completed' => 'غير مكتمل',
    ],
    
    'actions' => [
        'emergency_stop' => 'إيقاف طارئ',
        'refresh' => 'تحديث',
        'view_analytics' => 'عرض التحليلات',
        'view_details' => 'عرض التفاصيل',
        'view_logs' => 'عرض السجلات',
        'download_metrics' => 'تحميل المقاييس',
        'stop_training' => 'إيقاف التدريب',
        'restart' => 'إعادة تشغيل',
        'delete' => 'حذف',
        'export_selected' => 'تصدير المحدد',
        'stop_selected' => 'إيقاف المحدد',
        'delete_selected' => 'حذف المحدد',
        'trigger_new' => 'بدء تدريب جديد',
        'view_queue' => 'عرض الطابور',
        'analytics' => 'التحليلات',
        'export_all' => 'تصدير الكل',
        'close' => 'إغلاق',
        'stop_all' => 'إيقاف الكل',
    ],
    
    'form' => [
        'model_type' => 'نوع النموذج',
        'priority' => 'الأولوية',
        'min_data_points' => 'الحد الأدنى لنقاط البيانات',
        'min_data_points_help' => 'الحد الأدنى لعدد نقاط البيانات المطلوبة للتدريب',
        'use_latest_data' => 'استخدام أحدث البيانات',
        'use_latest_data_help' => 'استخدام البيانات الأحدث فقط للتدريب',
        'send_notification' => 'إرسال إشعار',
        'send_notification_help' => 'إرسال إشعار عند اكتمال التدريب',
    ],
    
    'status' => [
        'pending' => 'في الانتظار',
        'running' => 'قيد التشغيل',
        'completed' => 'مكتمل',
        'failed' => 'فشل',
        'cancelled' => 'ملغي',
    ],
    
    'model_types' => [
        'weakness_model' => 'نموذج تحديد نقاط الضعف',
        'recommendation_model' => 'نموذج توصيات الاختبارات',
        'analytics_model' => 'نموذج التحليلات',
        'combined_model' => 'النموذج المدمج',
    ],
    
    'priority' => [
        'low' => 'منخفض',
        'normal' => 'عادي',
        'high' => 'عالي',
        'urgent' => 'عاجل',
    ],
    
    'messages' => [
        'no_sessions' => 'لم يتم العثور على جلسات تدريب',
        'no_sessions_description' => 'ابدأ جلسة تدريب جديدة للبدء.',
    ],
    
    'modals' => [
        'emergency_stop' => 'إيقاف طارئ لجميع التدريبات',
        'emergency_stop_description' => 'سيؤدي هذا إلى إيقاف جميع جلسات التدريب الجارية فوراً. لا يمكن التراجع عن هذا الإجراء.',
        'stop_training' => 'إيقاف جلسة التدريب',
        'stop_training_description' => 'هل أنت متأكد من رغبتك في إيقاف جلسة التدريب هذه؟',
        'delete_session' => 'حذف جلسة التدريب',
        'delete_session_description' => 'هل أنت متأكد من رغبتك في حذف جلسة التدريب هذه؟',
    ],
    
    'notifications' => [
        'training_triggered' => 'تم بدء التدريب بنجاح',
        'training_triggered_body' => 'تم بدء التدريب :training_id لـ :model_type',
        'training_failed' => 'فشل في بدء التدريب',
        'training_failed_body' => 'فشل في بدء جلسة التدريب',
        'training_restarted' => 'تم إعادة تشغيل التدريب بنجاح',
        'training_restarted_body' => 'تم بدء التدريب الجديد :new_training_id ليحل محل :original_id',
        'restart_failed' => 'فشل في إعادة تشغيل التدريب',
        'restart_failed_body' => 'فشل في إعادة تشغيل جلسة التدريب',
        'data_refreshed' => 'تم تحديث البيانات بنجاح',
        'emergency_stop_completed' => 'تم الإيقاف الطارئ',
        'emergency_stop_completed_body' => 'تم إيقاف :stopped من أصل :total جلسات جارية',
        'stop_failed' => 'فشل في إيقاف التدريب',
        'no_logs' => 'لا توجد سجلات متاحة',
        'no_logs_body' => 'سجلات التدريب غير متوفرة لهذه الجلسة',
        'session_deleted' => 'تم حذف جلسة التدريب',
        'session_deleted_body' => 'تم حذف جلسة التدريب :training_id',
        'multiple_stopped' => 'تم إيقاف عدة جلسات',
        'multiple_stopped_body' => 'تم إيقاف :count جلسات تدريب',
        'multiple_deleted' => 'تم حذف عدة جلسات',
        'multiple_deleted_body' => 'تم حذف :count جلسات تدريب',
        'queue_status' => 'حالة طابور التدريب',
        'queue_status_body' => 'في الانتظار: :pending | قيد التشغيل: :running',
        'cache_cleared' => 'تم مسح التخزين المؤقت بنجاح',
    ],
];
