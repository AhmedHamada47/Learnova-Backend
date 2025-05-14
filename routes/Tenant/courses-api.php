<?php

use App\Http\Controllers\Api\Tenant\Education\CourseController;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

Route::middleware([
    'api',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
])->group(function () {
    // Course routes - publicly accessible
    Route::prefix('courses')->group(function () {
        Route::get('/', [CourseController::class, 'index']);
        Route::get('/featured', [CourseController::class, 'featured']);
        Route::get('/departments', [CourseController::class, 'departments']);
        Route::get('/by-department', [CourseController::class, 'byDepartment']);
        Route::get('/filter', [CourseController::class, 'filter']);
        Route::get('/paginate', [CourseController::class, 'paginate']);
        Route::get('/filter-by-level', [CourseController::class, 'filterByEducationalLevel']);
        Route::get('/education-levels', [CourseController::class, 'educationLevels']);
        Route::get('/{course}', [CourseController::class, 'show']);
    });

    // Protected routes that require authentication
    Route::middleware('auth:sanctum')->group(function () {
        // Add any protected course routes here in the future
    });
});
