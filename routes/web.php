<?php

use App\Http\Controllers\ApiDocsController;
use App\Http\Controllers\ApiDebuggerController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

// API Documentation Routes
Route::get('/api-docs', [ApiDocsController::class, 'index'])->name('api.docs');

// API Debugger Routes
Route::get('/api-debugger', [ApiDebuggerController::class, 'index'])->name('api.debugger');

// Define a custom 404 route for non-existent routes
Route::fallback(function () {
    return view('errors.404');
});
