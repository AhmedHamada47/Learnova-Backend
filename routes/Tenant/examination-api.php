<?php

use App\Http\Controllers\Api\Tenant\Examination\OnlineExamController;
use App\Http\Controllers\Api\Tenant\Examination\GetExamsController;
use App\Models\Tenant\Examination\OnlineExamStudentAnswer;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

// Configure route model bindings
Route::bind('studentAnswer', function ($value) {
    return OnlineExamStudentAnswer::with([
        'question.choices',
        'question.courseIdea:id,name',
        'onlinePassedExam.onlineExam'
    ])->findOrFail($value);
});

Route::middleware([
    'api',
])->group(function () {
    // Examination routes with authentication
    Route::prefix('examination')->middleware('auth:sanctum')->group(function () {
        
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
        Route::post('online-exams/{exam}/questions', [OnlineExamController::class, 'getQuestions']);
        Route::post('submit-answer/{studentAnswer}', [OnlineExamController::class, 'submitAnswer'])
            ->where('studentAnswer', '[0-9]+');
    });
});
