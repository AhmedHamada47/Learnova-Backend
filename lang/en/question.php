<?php

return [
    // Question resource labels
    'question_bank' => 'Question Bank',
    'question' => 'Question',
    'questions' => 'Questions',
    'add_question' => 'Add Question',
    'edit_question' => 'Edit Question',
    'view_question' => 'View Question',
    'delete_question' => 'Delete Question',
    
    // Question types
    'type' => 'Question Type',
    'type_selection' => 'Select Question Type',
    'type_info' => 'Question Type Information',
    'multiple_choice' => 'Multiple Choice',
    'true_false' => 'True/False',
    'keywords_essay' => 'Essay with Keywords',
    
    // Question type descriptions
    'multiple_choice_desc' => 'A question with multiple answer options where one or more can be correct.',
    'true_false_desc' => 'A question with only two possible answers: True or False.',
    'keywords_essay_desc' => 'An open-ended question where answers are evaluated based on the presence of specific keywords.',
    
    // Question fields
    'basic_info' => 'Basic Information',
    'name' => 'Question Title',
    'text' => 'Question Text',
    'hardness' => 'Difficulty Level',
    'easy' => 'Easy',
    'medium' => 'Medium',
    'hard' => 'Hard',
    'course_idea' => 'Study Part',
    'idea_name' => 'Study Part Name',
    'course' => 'Course',
    'explanation' => 'Explanation',
    'explanation_help' => 'Provide an explanation for the correct answer. This will be shown to students after they answer the question.',
    'image' => 'Question Image',
    
    // Multiple choice options
    'multiple_choice_options' => 'Answer Options',
    'options' => 'Options',
    'choices' => 'Answer Choices',
    'choice_text' => 'Choice Text',
    'is_correct' => 'Correct Answer',
    'correct_answer_required' => 'You must mark at least one option as the correct answer',
    'one_correct_answer_required' => 'You must select exactly one correct answer',
    'only_one_correct_answer' => 'You cannot select more than one correct answer',
    
    // True/False options
    'true_false_options' => 'True/False Option',
    'correct_answer' => 'Correct Answer',
    'true' => 'True',
    'false' => 'False',
    
    // Keywords essay options
    'keywords_essay_options' => 'Essay Keywords',
    'keywords' => 'Keywords',
    'keywords_help' => 'Add keywords that should be present in the student\'s answer for it to be considered correct. Press Enter after each keyword.',
    
    // Validation messages
    'validation' => [
        'type_required' => 'Please select a question type',
        'name_required' => 'Question title is required',
        'text_required' => 'Question text is required',
        'hardness_required' => 'Difficulty level is required',
        'course_idea_required' => 'Study part is required',
        'choices_required' => 'At least two choices are required for multiple choice questions',
        'correct_choice_required' => 'At least one choice must be marked as correct',
        'tf_correct_answer_required' => 'Please select the correct answer (True or False)',
        'keywords_required' => 'At least one keyword is required for essay questions',
    ],
    
    // Success messages
    'success' => [
        'created' => 'Question created successfully',
        'updated' => 'Question updated successfully',
        'deleted' => 'Question deleted successfully',
    ],
];
