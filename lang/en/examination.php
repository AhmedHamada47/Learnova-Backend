<?php

return [
    // General
    'name' => 'Name',
    'course' => 'Course',
    'total_marks' => 'Total Marks',
    'order' => 'Order',
    'type' => 'Type',
    'content' => 'Content',
    'course_idea' => 'Course Idea',
    'mark' => 'Mark',
    'actions' => 'Actions',
    'delete' => 'Delete',
    'add' => 'Add',
    'questions' => 'Questions',
    
    // Exam details
    'exam_details' => 'Exam Details',
    'question_number' => 'Question Number',
    
    // Exam items
    'current_exam_items' => 'Current Exam Items',
    'no_questions_selected' => 'No questions have been selected yet',
    'static_question' => 'Static Question',
    'random_group' => 'Random Group',
    'question_not_found' => 'Question not found',
    'group_not_found' => 'Group not found',
    
    // Adding static questions
    'add_static_question' => 'Add Static Question',
    'select_question' => 'Select Question',
    'question_mark' => 'Question Mark',
    'add_question' => 'Add Question',
    'static_question_added' => 'Static question added successfully',
    'error_adding_question' => 'Error adding question',
    
    // Adding random question groups
    'add_random_question_group' => 'Add Random Question Group',
    'add_random_question_groups' => 'Add Random Question Groups',
    'hardness_level' => 'Hardness Level',
    'easy' => 'Easy',
    'medium' => 'Medium',
    'hard' => 'Hard',
    'question_count' => 'Question Count',
    'mark_per_question' => 'Mark Per Question',
    'add_random_group' => 'Add Random Group',
    'random_group_added' => 'Random question group added successfully',
    'error_adding_random_group' => 'Error adding random question group',
    'not_enough_questions' => 'Not enough questions',
    'available_questions_count' => 'Only :available questions available, but you requested :requested',
    
    // Actions
    'delete_item_warning' => 'Are you sure you want to delete this item? This action cannot be undone.',
    'error_deleting_item' => 'Error deleting item',
    'item_deleted_successfully' => 'Item deleted successfully',
    'items_reordered' => 'Items reordered successfully',
    
    // Summary
    'summary' => 'Summary',
    'total_items' => 'Total Items',
    'total_questions' => 'Total Questions',
    
    // Page title
    'manage_exam_items_for' => 'Manage Exam Items for: :exam',
    
    // API messages for get_questions endpoint
    'api' => [
        'exam' => [
            'unauthorized' => 'You are not authorized to take this exam',
            'not_available' => 'This exam is not available for taking at this time',
            'questions_retrieved' => 'Exam questions retrieved successfully',
            'questions_error' => 'An error occurred while retrieving exam questions',
            'session_created' => 'Exam session created successfully',
            'session_error' => 'Failed to create exam session',
        ],
        'submit_answer' => [
            'success' => 'Answer submitted successfully',
            'unauthorized' => 'You are not authorized to submit this answer',
            'invalid_status' => 'Cannot submit answer at this time. Exam is not in progress',
            'already_answered' => 'This question has already been answered',
            'time_expired' => 'Exam time has expired',
            'validation_failed' => 'Answer validation failed',
            'marking_failed' => 'Answer marking failed',
            'error' => 'An error occurred while submitting the answer',
            'validation' => [
                'choice_required' => 'Please select an answer choice',
                'choice_invalid' => 'Invalid answer choice format',
                'choice_positive' => 'Answer choice must be a positive number',
                'choice_not_found' => 'Selected answer choice not found for this question',
                'text_required' => 'Please provide your answer text',
                'text_invalid' => 'Answer text must be a valid string',
                'text_min_length' => 'Answer text must be at least 10 characters long',
                'text_max_length' => 'Answer text cannot exceed 5000 characters',
            ],
            'feedback' => [
                'correct' => 'Correct answer!',
                'incorrect' => 'Incorrect answer',
                'partial' => 'Partially correct (:percentage%)',
                'invalid_choice' => 'Selected choice is not valid for this question',
            ],
            'format' => [
                'multiple_choice' => 'Expected format: {"choice_id": number}',
                'true_false' => 'Expected format: {"choice_id": number}',
                'keywords_essay' => 'Expected format: {"text": "your answer text"}',
            ],
            'attributes' => [
                'choice' => 'answer choice',
                'text' => 'answer text',
            ],
        ],
        'finish_exam' => [
            'success' => 'Exam finished successfully',
            'unauthorized' => 'You are not authorized to finish this exam',
            'invalid_status' => 'Cannot finish exam at this time. Exam is not in progress',
            'already_finished' => 'This exam has already been finished',
            'error' => 'An error occurred while finishing the exam',
        ],
    ],
];