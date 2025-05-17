<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Controllers\CsrfCookieController;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

// Examination routes
Route::middleware([
    'web',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
    'auth',
])->prefix('examination')->name('tenant.examination.')->group(function () {
//    Route::get('/student-answers/{passedExam}', [\App\Http\Controllers\Tenant\Examination\StudentAnswersController::class, 'show'])
//        ->name('student-answers');
});

// Include Course API Routes
Route::middleware(['api', InitializeTenancyByDomain::class, PreventAccessFromCentralDomains::class])
    ->prefix('api')
    ->group(base_path('routes/Tenant/courses-api.php'));

// Include Material API Routes
Route::middleware(['api', InitializeTenancyByDomain::class, PreventAccessFromCentralDomains::class])
    ->prefix('api')
    ->group(base_path('routes/Tenant/material-api.php'));

/*
|--------------------------------------------------------------------------
| Tenant Routes
|--------------------------------------------------------------------------
|
| Here you can register the tenant routes for your application.
| These routes are loaded by the TenantRouteServiceProvider.
|
| Feel free to customize them however you want. Good luck!
|
*/

Route::middleware([
    'web',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
])->group(function () {
    Route::get('/', function () {
        return 'This is your multi-tenant application. The id of the current tenant is ' . tenant('id');
    });
});
Route::middleware([
    'web', // This includes session middleware
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
])->group(function () {
    // Your routes here

    // Add a CSRF token testing route
    Route::get('/csrf-token', function () {
        return response()->json([
            'token' => csrf_token(),
            'tenant' => tenant('id'),
            'domain' => request()->getHost(),
        ]);
    });
    
    // Exam model PDF download route
    Route::get('/exam-models/{model}/download-pdf', [\App\Http\Controllers\Tenant\OfflineExamModelPdfController::class, 'download'])
        ->name('tenant.exam-models.download-pdf')
        ->middleware(['auth:web']);
        
    // Test routes
    Route::get('/test/exam-model', [\App\Http\Controllers\Tenant\TestController::class, 'testExamModel'])
        ->name('tenant.test.exam-model');
});
Route::group(['prefix' => config('sanctum.prefix', 'sanctum')], static function () {
    Route::get('/csrf-cookie', [CsrfCookieController::class, 'show'])
        ->middleware([
            'web',
            'universal',
            InitializeTenancyByDomain::class // Use tenancy initialization middleware of your choice
        ])->name('sanctum.csrf-cookie');
});
