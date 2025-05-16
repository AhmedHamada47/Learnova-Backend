<?php

use App\Http\Controllers\Api\VerificationController;
use App\Http\Controllers\Api\Tenant\CourseController;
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

// Direct handler for the request-docs 
Route::get('/api/courses/search/api/courses/search', function (Request $request) {
    // Forward to the CourseController search method
    $controller = new CourseController();
    return $controller->search($request);
});
