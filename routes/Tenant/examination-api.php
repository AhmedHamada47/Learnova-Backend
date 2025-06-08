<?php

use App\Http\Controllers\Api\Tenant\Examination\OnlineExamController;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

Route::middleware([
    'api',
])->group(function () {
    // Examination routes with authentication
    Route::prefix('examination')->middleware('auth:sanctum')->group(function () {
        // GET method (ID in URL)
        Route::get('online-exams/{id}', [OnlineExamController::class, 'getExam']);

        // POST method (ID in request body)
        Route::post('online-exams', [OnlineExamController::class, 'getExamById']);

        // Get questions for an online exam
        Route::post('online-exams/{exam}/questions', [OnlineExamController::class, 'getQuestions']);
    });
});
