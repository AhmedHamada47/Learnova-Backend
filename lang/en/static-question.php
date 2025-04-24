<?php

return [
    'singular' => 'Static Question',
    'plural'   => 'Static Questions',
    'resource' => [
        'label' => 'Static Question',
        'plural_label' => 'Static Questions',
    ],
    'fields' => [
        'question' => 'Question',
        'question_mark' => 'Question Mark',
    ],
    'actions' => [
        'set_question_mark' => 'Set Question Mark',
        'bulk_set_question_mark' => 'Set Question Mark for Selected',
    ],
    'modals' => [
        'set_question_mark' => [
            'title' => 'Set Question Mark',
            'label' => 'Question Mark Value',
            'submit' => 'Save',
            'cancel' => 'Cancel',
        ],
    ],
    'notifications' => [
        'bulk_update_success' => 'Updated question mark for :count questions successfully',
        'update_success' => 'Question mark updated successfully',
    ],
];