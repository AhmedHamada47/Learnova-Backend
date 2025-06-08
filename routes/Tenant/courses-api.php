<?php

use App\Http\Controllers\Api\Tenant\CourseController;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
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
])->prefix('courses')->group(function () {
    // Search courses - HIGHEST PRIORITY with stricter routing
    Route::get('/search', [CourseController::class, 'search']);
    Route::get('/search/{searchTerm}', [CourseController::class, 'search'])->where('searchTerm', '[^/]+');
    
    // Advanced filtering route
    Route::get('/filter', [CourseController::class, 'filter']);
    
    // Get featured courses
    Route::get('/featured', [CourseController::class, 'featured']);
    
    // Get all courses without pagination or filters
    Route::get('/all', [CourseController::class, 'all']);
    
    // Get education levels
    Route::get('/education-levels', [CourseController::class, 'educationLevels']);
    
    // Get education categories
    Route::get('/education-categories', [CourseController::class, 'educationCategories']);
    
    // Get courses by education level
    Route::get('/by-level/{levelId}', [CourseController::class, 'byEducationLevel'])->where('levelId', '[0-9]+');
    
    // List all courses (with filters and pagination)
    Route::get('/', [CourseController::class, 'index']);
    
    // Get course details - LAST with strict numeric constraint
    Route::get('/{id}', [CourseController::class, 'show'])->where('id', '[0-9]+');
});
