<?php

use App\Http\Controllers\Api\VerificationController;
use App\Http\Controllers\Api\Tenant\CourseController;
use App\Http\Controllers\Api\Tenant\MaterialController;
use App\Models\Tenant\Education\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Explicit route definitions for the problematic paths
Route::get('api/courses/filter/api/courses/filter', function (Request $request) {
    $controller = new CourseController();
    return $controller->filter($request);
});

Route::get('api/courses/filter/api/courses/filter/api/courses/filter', function (Request $request) {
    $controller = new CourseController();
    return $controller->filter($request);
});

Route::get('api/courses/search/api/courses/search', function (Request $request) {
    $controller = new CourseController();
    return $controller->search($request);
});

Route::get('api/courses/search/api/courses/search/api/courses/search', function (Request $request) {
    $controller = new CourseController();
    return $controller->search($request);
});

// For Laravel Request Docs discovery of material endpoints
Route::get('api/materials/course/{courseId}', [MaterialController::class, 'getContent']);
Route::get('api/materials/{id}', [MaterialController::class, 'getItem'])->where('id', '[0-9]+');
