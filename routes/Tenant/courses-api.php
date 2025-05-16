<?php

use App\Http\Controllers\Api\Tenant\CourseController;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

/*
|--------------------------------------------------------------------------
| Course API Routes
|--------------------------------------------------------------------------
|
| These routes are related to course operations in the tenant context.
|
*/

Route::middleware([
    'api',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
])->prefix('api/courses')->group(function () {
    // List all courses (with filters and pagination)
    Route::get('/', [CourseController::class, 'index']);
    
    // Get featured courses
    Route::get('/featured', [CourseController::class, 'featured']);
    
    // Get all courses without pagination or filters
    Route::get('/all', [CourseController::class, 'all']);
    
    // Get education levels
    Route::get('/education-levels', [CourseController::class, 'educationLevels']);
    
    // Get education categories
    Route::get('/education-categories', [CourseController::class, 'educationCategories']);
    
    // Search courses
    Route::get('/search', [CourseController::class, 'search']);
    
    // Get courses by education level
    Route::get('/by-level/{levelId}', [CourseController::class, 'byEducationLevel']);
    
    // Get course details
    Route::get('/{id}', [CourseController::class, 'show']);
});
