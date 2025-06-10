<?php

return [
    /*
    |--------------------------------------------------------------------------
    | API Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines are used for API responses and error messages
    | throughout the application. Feel free to modify them according to your
    | application's requirements.
    |
    */

    // Rate limiting messages
    'rate_limit_exceeded' => 'Too many requests. Please try again later.',
    'admin_rate_limit_exceeded' => 'Admin rate limit exceeded. Please try again later.',
    'quick_practice_rate_limit_exceeded' => 'Quick practice rate limit exceeded. You can practice again in an hour.',
    'quiz_generation_rate_limit_exceeded' => 'Quiz generation rate limit exceeded. You can generate more quizzes in an hour.',

    // Quiz generation messages
    'quiz_generation' => [
        'success' => 'Personalized quiz generated successfully',
        'failed' => 'Failed to generate quiz recommendation',
        'ai_service_unavailable' => 'AI service is currently unavailable. Please try again later.',
        'no_questions_available' => 'No questions available for this course at the moment.',
        'invalid_course' => 'The specified course does not exist or is not accessible.',
        'processing_error' => 'An error occurred while processing your quiz request.',
    ],

    // Validation messages
    'validation' => [
        'course_id_required' => 'Course ID is required.',
        'course_id_invalid' => 'The specified course does not exist.',
        'num_questions_invalid' => 'Number of questions must be between 1 and 50.',
        'time_limit_invalid' => 'Time limit must be between 1 and 300 minutes.',
    ],

    // General API messages
    'success' => 'Operation completed successfully',
    'error' => 'An error occurred while processing your request',
    'unauthorized' => 'You are not authorized to perform this action',
    'forbidden' => 'Access denied',
    'not_found' => 'The requested resource was not found',
    'internal_error' => 'Internal server error occurred',
    'service_unavailable' => 'Service is temporarily unavailable',
];
