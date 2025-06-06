<?php
// File: routes/Tenant/users-api.php

use App\Http\Controllers\Api\StudentCompleteCoursesController;
use App\Http\Controllers\Api\StudentCoursesController;
use App\Http\Controllers\Api\VerificationController;
use App\Http\Controllers\Api\StudentProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

Route::middleware([
'api'
])->group(function () {
    // Public routes
    Route::post('/login', [AuthController::class, 'login'])->middleware(['guest:sanctum']);
    Route::post('/register', [AuthController::class, 'register'])->middleware(['guest:sanctum']);

    // Protected routes
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);

        // Verification routes
        Route::post('/email/verify', [VerificationController::class, 'verifyEmail']);
        Route::post('/email/resend', [VerificationController::class, 'resendEmailVerification']);
        Route::post('/phone/verify', [VerificationController::class, 'verifyPhone']);
        Route::post('/phone/resend', [VerificationController::class, 'resendPhoneVerification']);

        // Student profile route
        Route::get('/student/profile', [StudentProfileController::class, 'profile']);
        Route::get('/courses', [StudentCoursesController::class, 'all-available-courses']);
        // Get all courses student has registered for (current and previous semesters)
        Route::get('/student/registered-courses', [StudentCoursesController::class, 'getRegisteredCourses']);

        // Get available courses student can register for (current semester only)
        Route::get('/student/available-courses', [StudentCoursesController::class, 'getAvailableCourses']);

        // Register student for new courses
        Route::post('/student/register-courses', [StudentCoursesController::class, 'registerCourses']);
    });
});
