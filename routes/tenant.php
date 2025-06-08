<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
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

// Include Examination API Routes
Route::middleware(['api', InitializeTenancyByDomain::class, PreventAccessFromCentralDomains::class])
    ->prefix('api')
    ->group(base_path('routes/Tenant/examination-api.php'));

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
    
    // Language switch routes for tenant (with unique names)
    Route::get('language/{locale}', function ($locale) {
        // Only allow valid locales
        $allowedLocales = ['en', 'ar'];

        if (array_key_exists($locale, config('app.locales')) || in_array($locale, $allowedLocales)) {
            // Validate that the locale is a simple string
            if (strlen($locale) <= 10 && preg_match('/^[a-z]{2}(-[A-Z]{2})?$/', $locale)) {
                Session::put('locale', $locale);
                App::setLocale($locale);
                // Also set the cookie
                cookie()->queue(cookie()->forever('filament_language_switch_locale', $locale));
            }
        }

        return redirect()->back();
    })->name('tenant.locale.switch');
    
    // Alias routes
    Route::get('language-switch/{locale}', function ($locale) {
        return redirect()->route('tenant.locale.switch', ['locale' => $locale]);
    })->name('tenant.language.switch');
    
    Route::get('filament-language-switch/{locale}', function ($locale) {
        return \BezhanSalleh\FilamentLanguageSwitch\LanguageSwitch::trigger($locale);
    })->name('tenant.filament-language-switch');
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
        
    // Debug route to check language routes
    Route::get('/debug/routes', function () {
        $routes = [];
        foreach (Route::getRoutes() as $route) {
            if (str_contains($route->getName() ?? '', 'locale') || str_contains($route->getName() ?? '', 'language')) {
                $routes[] = [
                    'name' => $route->getName(),
                    'uri' => $route->uri(),
                    'methods' => $route->methods(),
                ];
            }
        }
        return response()->json($routes);
    })->name('debug.routes');
});
Route::group(['prefix' => config('sanctum.prefix', 'sanctum')], static function () {
    Route::get('/csrf-cookie', [CsrfCookieController::class, 'show'])
        ->middleware([
            'web',
            'universal',
            InitializeTenancyByDomain::class // Use tenancy initialization middleware of your choice
        ])->name('sanctum.csrf-cookie');
});
