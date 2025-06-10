<?php

namespace App\Providers;

use App\Models\Tenant\Examination\OnlineExamStudentAnswer;
use App\Policies\ExamCategoryPolicy;
use App\Policies\OnlineExamPolicy;
use App\Policies\StudentExamPolicy;
use App\Services\Tenant\CDC\CdcConnectorService;
use BezhanSalleh\FilamentLanguageSwitch\LanguageSwitch;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register CDC Connector Service
        $this->app->singleton(CdcConnectorService::class, function ($app) {
            return new CdcConnectorService();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')||$this->app->environment('development')) {
            URL::forceScheme('https');
        }
        Gate::Policy("ExamCategory", ExamCategoryPolicy::class);
        Gate::Policy("OnlineExam", OnlineExamPolicy::class);
        Gate::policy(OnlineExamStudentAnswer::class, StudentExamPolicy::class);

        LanguageSwitch::configureUsing(function (LanguageSwitch $switch) {
            $switch
                ->locales(['en', 'ar'])
                ->labels([
                    'en' => 'English',
                    'ar' => 'العربية',
                ])
                ->flags([
                    'en' => asset('images/flags/us.svg'),
                    'ar' => asset('images/flags/sa.svg'),
                ])
                ->circular()
                ->visible(fn() => true);
        });

        // Configure custom rate limiters for AI API endpoints
        $this->configureRateLimiters();

        if ($this->app->runningInConsole() &&
            env('AUTO_REGISTER_CDC', true) &&
            !$this->app->runningUnitTests() &&
            $this->app['config']->get('database.connections.central')) {

            // Don't run during composer scripts
            if (!in_array('--no-scripts', $_SERVER['argv'] ?? [])) {
                $this->app->booted(function () {
                    // Use a try/catch to avoid failing the entire build if this fails
                    try {
                        // Only attempt if we can connect to the database
                        if ($this->app->make('db')->connection('central')->getDatabaseName()) {
                            $this->app->make(Kernel::class)
                                ->call('cdc:connectors', ['action' => 'create', '--tenant' => 'all']);
                        }
                    } catch (\Exception $e) {
                        // Log the error but don't fail the build
                        $this->app->make('log')->warning(
                            "Auto CDC connector registration skipped: " . $e->getMessage()
                        );
                    }
                });
            }
        }
    }

    /**
     * Configure custom rate limiters for AI API endpoints
     */
    private function configureRateLimiters(): void
    {
        // Student AI API rate limiter - 60 requests per minute
        RateLimiter::for('student-ai-api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip())
                ->response(function () {
                    return response()->json([
                        'success' => false,
                        'message' => __('api.rate_limit_exceeded'),
                        'error_code' => 'RATE_LIMIT_EXCEEDED',
                        'retry_after' => 60
                    ], 429);
                });
        });

        // Admin AI API rate limiter - 120 requests per minute for admin users
        RateLimiter::for('admin-ai-api', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip())
                ->response(function () {
                    return response()->json([
                        'success' => false,
                        'message' => __('api.admin_rate_limit_exceeded'),
                        'error_code' => 'ADMIN_RATE_LIMIT_EXCEEDED',
                        'retry_after' => 60
                    ], 429);
                });
        });

        // Quick practice rate limiter - 20 requests per hour
        RateLimiter::for('quick-practice', function (Request $request) {
            return Limit::perHour(20)->by($request->user()?->id ?: $request->ip())
                ->response(function () {
                    return response()->json([
                        'success' => false,
                        'message' => __('api.quick_practice_rate_limit_exceeded'),
                        'error_code' => 'QUICK_PRACTICE_RATE_LIMIT_EXCEEDED',
                        'retry_after' => 3600
                    ], 429);
                });
        });

        // Health check rate limiter - 30 requests per minute
        RateLimiter::for('health-check', function (Request $request) {
            return Limit::perMinute(30)->by($request->ip())
                ->response(function () {
                    return response()->json([
                        'success' => false,
                        'message' => 'Health check rate limit exceeded',
                        'retry_after' => 60
                    ], 429);
                });
        });

        // Public AI endpoints rate limiter - 10 requests per minute
        RateLimiter::for('public-ai', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip())
                ->response(function () {
                    return response()->json([
                        'success' => false,
                        'message' => 'Public API rate limit exceeded',
                        'retry_after' => 60
                    ], 429);
                });
        });

        // Webhook rate limiter - 100 requests per minute
        RateLimiter::for('webhook', function (Request $request) {
            return Limit::perMinute(100)->by($request->ip())
                ->response(function () {
                    return response()->json([
                        'success' => false,
                        'message' => 'Webhook rate limit exceeded',
                        'retry_after' => 60
                    ], 429);
                });
        });
        
        // Quiz generation rate limiter - 10 requests per hour for quiz generation
        RateLimiter::for('quiz-generation', function (Request $request) {
            return Limit::perHour(10)->by($request->user()?->id ?: $request->ip())
                ->response(function () {
                    return response()->json([
                        'success' => false,
                        'message' => __('api.quiz_generation_rate_limit_exceeded'),
                        'error_code' => 'QUIZ_GENERATION_RATE_LIMIT_EXCEEDED',
                        'retry_after' => 3600,
                        'limit_info' => [
                            'max_attempts' => 10,
                            'time_window' => 'per hour',
                            'reason' => 'Quiz generation is computationally intensive'
                        ]
                    ], 429);
                });
        });
    }
}
