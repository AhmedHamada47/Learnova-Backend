<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;
use Stancl\Tenancy\Middleware\CheckTenantForMaintenanceMode;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        using: function (){
            $centralDomains = config('tenancy.central_domains');

//            foreach($centralDomains as $domain):
//                //web routes for central
//                Route::middleware(['web','throttle:60,1'])
//                    ->domain($domain)
//                    ->group(base_path('routes/web.php'));
//                //api routes for central
//                Route::middleware(['api','throttle:60,1'])
//                    ->domain($domain)
//                    ->group(base_path('routes/api.php'));
//            endforeach;
            Route::middleware(['web','throttle:60,1'])
                ->group(function () use ($centralDomains) {
                    foreach($centralDomains as $domain):
                        Route::domain($domain)
                            ->group(base_path('routes/web.php'));
                    endforeach;
                });

            Route::middleware(['api','throttle:60,1'])
                ->group(function () use ($centralDomains) {
                    foreach($centralDomains as $domain):
                        Route::domain($domain)
                            ->group(base_path('routes/api.php'));
                    endforeach;
                });
            //web routes for tenant
            Route::middleware(['web','throttle:60,1',CheckTenantForMaintenanceMode::class])->group(base_path('routes/tenant.php'));
            //api routes for tenant
            Route::middleware(['throttle:60,1',InitializeTenancyByDomain::class,PreventAccessFromCentralDomains::class,'api',CheckTenantForMaintenanceMode::class])->group(function (){
                Route::prefix('api')->group(base_path('routes/Tenant/users-api.php'));
                Route::prefix('api')->group(base_path('routes/Tenant/examination-api.php'));
                Route::prefix('api')->group(base_path('routes/Tenant/ai-api.php'));
                Route::prefix('api')->group(base_path('routes/Tenant/material-api.php'));
            });

        },
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->statefulApi();
        $middleware->use([
            \App\Http\Middleware\CorsMiddleware::class,
            \App\Http\Middleware\SetLocale::class,
            \App\Http\Middleware\SetFilamentLocale::class,
            // Ensure LaravelRequestDocsMiddleware is correctly loaded
            \Rakutentech\LaravelRequestDocs\LaravelRequestDocsMiddleware::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            'api/*',
        ]);
        $middleware->group('universal', []);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (AuthenticationException $e, $request) {
            if ($request->expectsJson()) {
                return json_response(success: false, message: __('messages.unauthenticated'), code: 401);
            }
//            return redirect()->guest(route('login'));
        });

        $exceptions->render(function (AuthorizationException|AccessDeniedHttpException $e, $request) {
            if ($request->expectsJson()) {
                return json_response(success: false, message: __('messages.unauthorized'), code: 403);
            }
            return redirect()->back()->with('error', __('messages.unauthorized'));
        });

        $exceptions->render(function (ValidationException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                    'errors' => $e->errors(),
                ], 422);
            }
            return redirect()->back()->withErrors($e->errors())->withInput();
        });

        $exceptions->render(function (\Illuminate\Database\Eloquent\ModelNotFoundException $e, $request) {
            if ($request->expectsJson()) {
                return json_response(success: false, message: __('messages.item_not_found'), code: 404);
            }
//            return response()->view('errors.404', [], 404);
        });

        $exceptions->render(function (\Symfony\Component\Translation\Exception\InvalidArgumentException $e, $request) {
            // Handle translation exceptions gracefully
            // Reset the locale to English (default) and clear any problematic cookies/session data
            App::setLocale('en');
            Session::forget('locale');
            setcookie('filament_language_switch_locale', '', time() - 3600, '/');

            if ($request->expectsJson()) {
                return json_response(success: false, message: 'A translation error occurred. Your language has been reset to English.', code: 500);
            }

            return redirect()->back()->with('error', 'A translation error occurred. Your language has been reset to English.');
        });

        $exceptions->render(function (\Exception $e, $request) {
            if ($request->expectsJson()) {
                return json_response(success: false, message: $e->getMessage(), code: 500);
            }
//            return response()->view('errors.500', ['message' => $e->getMessage()], 500);
        });
    })->create();
