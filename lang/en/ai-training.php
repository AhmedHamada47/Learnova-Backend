<?php

return [
    'navigation' => [
        'training_management' => 'Training Management',
    ],
    
    'labels' => [
        'training_session' => 'Training Session',
        'training_sessions' => 'Training Sessions',
        'training_id' => 'Training ID',
        'model_type' => 'Model Type',
        'status' => 'Status',
        'accuracy' => 'Accuracy',
        'data_points' => 'Data Points',
        'duration' => 'Duration',
        'started_at' => 'Started At',
        'completed_at' => 'Completed At',
        'priority' => 'Priority',
        'not_completed' => 'Not completed',
    ],
    
    'actions' => [
        'emergency_stop' => 'Emergency Stop',
        'refresh' => 'Refresh',
        'view_analytics' => 'View Analytics',
        'view_details' => 'View Details',
        'view_logs' => 'View Logs',
        'download_metrics' => 'Download Metrics',
        'stop_training' => 'Stop Training',
        'restart' => 'Restart',
        'delete' => 'Delete',
        'export_selected' => 'Export Selected',
        'stop_selected' => 'Stop Selected',
        'delete_selected' => 'Delete Selected',
        'trigger_new' => 'Start New Training',
        'view_queue' => 'View Queue',
        'analytics' => 'Analytics',
        'export_all' => 'Export All',
        'close' => 'Close',
        'stop_all' => 'Stop All',
    ],
    
    'form' => [
        'model_type' => 'Model Type',
        'priority' => 'Priority',
        'min_data_points' => 'Minimum Data Points',
        'min_data_points_help' => 'Minimum number of data points required for training',
        'use_latest_data' => 'Use Latest Data',
        'use_latest_data_help' => 'Use only the most recent data for training',
        'send_notification' => 'Send Notification',
        'send_notification_help' => 'Send notification when training completes',
    ],
    
    'status' => [
        'pending' => 'Pending',
        'running' => 'Running',
        'completed' => 'Completed',
        'failed' => 'Failed',
        'cancelled' => 'Cancelled',
    ],
    
    'model_types' => [
        'weakness_model' => 'Weakness Identification Model',
        'recommendation_model' => 'Quiz Recommendation Model',
        'analytics_model' => 'Analytics Model',
        'combined_model' => 'Combined Model',
    ],
    
    'priority' => [
        'low' => 'Low',
        'normal' => 'Normal',
        'high' => 'High',
        'urgent' => 'Urgent',
    ],
    
    'messages' => [
        'no_sessions' => 'No training sessions found',
        'no_sessions_description' => 'Start a new training session to get started.',
    ],
    
    'modals' => [
        'emergency_stop' => 'Emergency Stop All Training',
        'emergency_stop_description' => 'This will immediately stop all running training sessions. This action cannot be undone.',
        'stop_training' => 'Stop Training Session',
        'stop_training_description' => 'Are you sure you want to stop this training session?',
        'delete_session' => 'Delete Training Session',
        'delete_session_description' => 'Are you sure you want to delete this training session?',
    ],
    
    'notifications' => [
        'training_triggered' => 'Training started successfully',
        'training_triggered_body' => 'Training :training_id started for :model_type',
        'training_failed' => 'Training failed to start',
        'training_failed_body' => 'Failed to start the training session',
        'training_restarted' => 'Training restarted successfully',
        'training_restarted_body' => 'New training :new_training_id started to replace :original_id',
        'restart_failed' => 'Training restart failed',
        'restart_failed_body' => 'Failed to restart the training session',
        'data_refreshed' => 'Data refreshed successfully',
        'emergency_stop_completed' => 'Emergency stop completed',
        'emergency_stop_completed_body' => 'Stopped :stopped out of :total running sessions',
        'stop_failed' => 'Failed to stop training',
        'no_logs' => 'No logs available',
        'no_logs_body' => 'Training logs are not available for this session',
        'session_deleted' => 'Training session deleted',
        'session_deleted_body' => 'Training session :training_id has been deleted',
        'multiple_stopped' => 'Multiple sessions stopped',
        'multiple_stopped_body' => ':count training sessions have been stopped',
        'multiple_deleted' => 'Multiple sessions deleted',
        'multiple_deleted_body' => ':count training sessions have been deleted',
        'queue_status' => 'Training Queue Status',
        'queue_status_body' => 'Pending: :pending | Running: :running',
        'cache_cleared' => 'Cache cleared successfully',
    ],
];
