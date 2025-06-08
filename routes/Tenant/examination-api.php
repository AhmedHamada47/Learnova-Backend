<?php

use App\Http\Controllers\Api\Tenant\Examination\OnlineExamController;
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
        
        // Get available exams for authenticated student (with pagination and filters)
        Route::get('available-exams', [OnlineExamController::class, 'getAvailableExams']);
        
        // Get available exams grouped by course
        Route::get('available-exams/by-course', [OnlineExamController::class, 'getAvailableExamsByCourse']);
        
        // Get exam statistics for student
        Route::get('exam-statistics', [OnlineExamController::class, 'getExamStatistics']);
        
        // Get completed exams for student
        Route::get('completed-exams', [OnlineExamController::class, 'getCompletedExams']);
        
        // Get detailed results for specific exam attempt
        Route::get('exam-results/{examId}/{attemptId}', [OnlineExamController::class, 'getExamResults']);
        
        // Get student answers for specific exam attempt
        Route::get('exam-answers/{examId}/{attemptId}', [OnlineExamController::class, 'getExamAnswers']);
        
        // GET method (ID in URL) - Get specific exam details
        Route::get('online-exams/{id}', [OnlineExamController::class, 'getExam']);

        // POST method (ID in request body) - Get specific exam details
        Route::post('online-exams', [OnlineExamController::class, 'getExamById']);

        // Get questions for an online exam
        Route::post('online-exams/{exam}/questions', [OnlineExamController::class, 'getQuestions']);

        // Submit answer for a specific student answer
        Route::post('submit-answer/{studentAnswer}', [OnlineExamController::class, 'submitAnswer'])
            ->where('studentAnswer', '[0-9]+');
    });
});
