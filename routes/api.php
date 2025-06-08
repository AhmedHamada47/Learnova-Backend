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
