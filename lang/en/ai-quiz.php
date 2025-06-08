<?php

return [
    'navigation' => [
        'quiz_recommendations' => 'Quiz Recommendations',
    ],
    
    'labels' => [
        'quiz_recommendation' => 'Quiz Recommendation',
        'quiz_recommendations' => 'Quiz Recommendations',
        'recommendation_id' => 'Recommendation ID',
        'student' => 'Student',
        'course' => 'Course',
        'questions' => 'Questions',
        'questions_count' => 'questions',
        'difficulty' => 'Difficulty',
        'purpose' => 'Purpose',
        'accuracy' => 'Accuracy',
        'created' => 'Created',
        'completed' => 'Completed',
        'pending' => 'Pending',
        'focus_areas' => 'Focus Areas',
        'reasoning' => 'AI Reasoning',
        'estimated_time' => 'Estimated Time',
    ],
    
    'actions' => [
        'refresh' => 'Refresh',
        'view_analytics' => 'View Analytics',
        'view_details' => 'View Details',
        'view_questions' => 'View Questions',
        'explanation' => 'Explanation',
        'regenerate' => 'Regenerate',
        'close' => 'Close',
        'generate_new' => 'Generate New',
        'export_selected' => 'Export Selected',
        'delete_selected' => 'Delete Selected',
        'export_all' => 'Export All',
    ],
    
    'form' => [
        'student' => 'Student',
        'course' => 'Course',
        'question_count' => 'Number of Questions',
        'difficulty_preference' => 'Difficulty Preference',
        'purpose' => 'Purpose',
    ],
    
    'status' => [
        'completed' => 'Completed',
        'pending' => 'Pending',
    ],
    
    'difficulty' => [
        'easy' => 'Easy',
        'medium' => 'Medium',
        'hard' => 'Hard',
        'mixed' => 'Mixed',
        'adaptive' => 'Adaptive',
    ],
    
    'purpose' => [
        'practice' => 'Practice',
        'assessment' => 'Assessment',
        'review' => 'Review',
        'challenge' => 'Challenge',
    ],
    
    'messages' => [
        'no_recommendations' => 'No quiz recommendations found',
        'no_recommendations_description' => 'Generate recommendations for students to get started.',
    ],
    
    'notifications' => [
        'recommendation_generated' => 'Recommendation generated successfully',
        'recommendation_generated_body' => 'Generated :count questions for :student',
        'generation_failed' => 'Recommendation generation failed',
        'generation_failed_body' => 'Failed to generate quiz recommendation',
        'recommendation_regenerated' => 'Recommendation regenerated successfully',
        'recommendation_regenerated_body' => 'Generated :count new questions',
        'regeneration_failed' => 'Recommendation regeneration failed',
        'regeneration_failed_body' => 'Failed to regenerate quiz recommendation',
        'data_refreshed' => 'Data refreshed successfully',
        'explanation_title' => 'Recommendation Explanation',
        'no_explanation' => 'No explanation available',
        'no_explanation_body' => 'Explanation is not available for this recommendation',
        'recommendations_deleted' => 'Recommendations deleted',
        'recommendations_deleted_body' => ':count recommendations deleted successfully',
        'service_unavailable' => 'AI Service Unavailable',
    ],
    
    'analytics' => [
        'title' => 'Quiz Recommendations Analytics',
        'heading' => 'Quiz Recommendations Analytics Dashboard',
        'loading' => 'Loading analytics data...',
        'no_data' => 'No data available',
        'unknown_course' => 'Unknown Course',
        'chart_labels' => [
            'difficulty_distribution' => 'Difficulty Distribution',
            'purpose_distribution' => 'Purpose Distribution',
            'weekly_trends' => 'Weekly Trends',
            'course_performance' => 'Course Performance',
        ],
    ],
];
