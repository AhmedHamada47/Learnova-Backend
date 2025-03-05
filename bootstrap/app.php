<?php

use App\Http\Middleware\PreventStudentsMiddleware;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        using: function (){
            $centralDomains = config('tenancy.central_domains');

            foreach($centralDomains as $domain):
                //web routes for central
                Route::middleware(['web','throttle:60,1'])
                    ->domain($domain)
                    ->group(base_path('routes/web.php'));
                //api routes for central
                Route::middleware(['api','throttle:60,1'])
                    ->domain($domain)
                    ->group(base_path('routes/api.php'));
            endforeach;
            //web routes for tenant
            Route::middleware(['web','throttle:60,1'])->group(base_path('routes/tenant.php'));
            //api routes for tenant
            Route::middleware(['throttle:60,1',InitializeTenancyByDomain::class,PreventAccessFromCentralDomains::class,'api'])->group(function (){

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
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {

    })->create();
