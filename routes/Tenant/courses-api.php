<?php

use App\Http\Controllers\Api\Tenant\CourseController;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

Route::middleware([
    'api',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
])->prefix('api/courses')->group(function () {
    // Public course routes - no authentication required
    Route::get('/', [CourseController::class, 'index']);
    Route::get('/all', [CourseController::class, 'all']); // New endpoint: all courses without pagination
    Route::get('/paginated', [CourseController::class, 'paginated']); // New endpoint: paginated courses
    Route::get('/filter-by-level', [CourseController::class, 'filterByLevel']); // New endpoint: filter by level
    Route::get('/search', [CourseController::class, 'search']);
    Route::get('/featured', [CourseController::class, 'featured']);
    Route::get('/department/{departmentId}', [CourseController::class, 'getByDepartment']);
    Route::get('/level/{levelId}', [CourseController::class, 'getByLevel']);
    Route::get('/education-levels', [CourseController::class, 'getEducationLevels']);
    Route::get('/{id}', [CourseController::class, 'show']);
    
    // Protected course routes
    Route::middleware('auth:sanctum')->group(function () {
        // Add any protected course routes here
        // For example, if you want to add course enrollment functionality later:
        // Route::post('/{id}/enroll', [CourseController::class, 'enroll']);
    });
});
