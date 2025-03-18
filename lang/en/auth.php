<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines are used during authentication for various
    | messages that we need to display to the user. You are free to modify
    | these language lines according to your application's requirements.
    |
    */

    // Authentication Language Lines
    'failed' => 'These credentials do not match our records.',
    'password' => 'The provided password is incorrect.',
    'throttle' => 'Too many login attempts. Please try again in :seconds seconds.',

    // Custom Authentication Messages
    'login_success' => 'Successfully logged in!',
    'login_error' => 'An error occurred while trying to log in.',
    'logout_success' => 'Successfully logged out!',
    'unauthenticated' => 'You are not authenticated.',
    'user_info_retrieved' => 'User information retrieved successfully.',

    // Field Names
    'login_field' => 'Email or Phone',
    'password' => 'Password',
    'remember_me' => 'Remember Me',

    // Validation Messages
    'login_required' => 'Email or phone is required.',
    'password_required' => 'Password is required.',

    // Error Messages
    'invalid_email' => 'Please enter a valid email address.',
    'invalid_phone' => 'Please enter a valid phone number.',
    'account_inactive' => 'Your account is not active. Please contact support.',
    'account_locked' => 'Your account has been locked due to too many failed login attempts.',
];
