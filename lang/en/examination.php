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
    ],
];