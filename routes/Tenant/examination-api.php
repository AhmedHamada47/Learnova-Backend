<?php

use App\Http\Controllers\Api\Tenant\Examination\OnlineExamController;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

Route::middleware([
    'api',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
])->group(function () {
    // Examination routes with authentication
    Route::prefix('examination')->middleware('auth:sanctum')->group(function () {
        // GET method (ID in URL)
        Route::get('online-exams/{id}', [OnlineExamController::class, 'getExam']);
        
        // POST method (ID in request body)
        Route::post('online-exams', [OnlineExamController::class, 'getExamById']);
    });
    
    // For testing without auth (remove in production)
    Route::prefix('examination/public')->group(function () {
        Route::get('online-exams/{id}', [OnlineExamController::class, 'getExam']);
        Route::post('online-exams', [OnlineExamController::class, 'getExamById']);
    });
});
