<?php

use App\Http\Controllers\Api\Tenant\CourseController;
use App\Http\Controllers\Api\Tenant\MaterialController;
use App\Http\Controllers\Api\VerificationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Clean API routes - removed duplicate problematic paths

// For Laravel Request Docs discovery of material endpoints
Route::get('api/materials/course/{courseId}', [MaterialController::class, 'getContent']);
Route::get('api/materials/{id}', [MaterialController::class, 'getItem'])->where('id', '[0-9]+');

// For Laravel Request Docs discovery of examination endpoints
use App\Http\Controllers\Api\Tenant\Examination\OnlineExamController;
use App\Http\Controllers\Api\Tenant\Examination\GetExamsController;

Route::middleware('auth:sanctum')->prefix('examination')->group(function () {
    // Exam listing and statistics endpoints - handled by GetExamsController
    Route::get('available-exams', [GetExamsController::class, 'getAvailableExams']);
    Route::get('available-exams/by-course', [GetExamsController::class, 'getAvailableExamsByCourse']);
    Route::get('exam-statistics', [GetExamsController::class, 'getExamStatistics']);
    Route::get('completed-exams', [GetExamsController::class, 'getCompletedExams']);
    Route::get('exam-results/{examId}/{attemptId}', [GetExamsController::class, 'getExamResults']);
    Route::get('exam-answers/{examId}/{attemptId}', [GetExamsController::class, 'getExamAnswers']);
    
    // Exam taking endpoints - handled by OnlineExamController
    Route::get('online-exams/{id}', [OnlineExamController::class, 'getExam']);
    Route::post('online-exams', [OnlineExamController::class, 'getExamById']);
});
