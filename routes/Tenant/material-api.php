<?php

use App\Http\Controllers\Api\Tenant\MaterialController;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

/*
|--------------------------------------------------------------------------
| Material API Routes
|--------------------------------------------------------------------------
|
| These routes are related to course material operations in the tenant context.
|
*/

Route::middleware([
    'api',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
])->prefix('materials')->group(function () {
    // Get all materials for a specific course
    Route::get('/course/{courseId}', [MaterialController::class, 'getContent']);
    
    // Get specific material details
    Route::get('/{id}', [MaterialController::class, 'getItem'])->where('id', '[0-9]+');
});
