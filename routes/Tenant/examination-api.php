<?php

use App\Http\Controllers\Api\Tenant\Examination\OnlineExamController;
use App\Http\Controllers\Api\Tenant\Examination\GetExamsController;
use App\Models\Tenant\Examination\OnlineExamStudentAnswer;
use App\Models\Tenant\Examination\OnlinePassedExam;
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

Route::bind('passedExam', function ($value) {
    return OnlinePassedExam::with([
        'onlineExam:id,name,min_percentage,show_student_answers_after_finish',
        'onlineExamStudentAnswers:id,online_passed_exam_id,max_question_mark,student_awarded_mark'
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
        Route::post('finish-exam/{passedExam}', [OnlineExamController::class, 'finishExam'])
            ->where('passedExam', '[0-9]+');
    });
});
