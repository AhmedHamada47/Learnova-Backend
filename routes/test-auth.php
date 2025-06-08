<?php

use App\Models\Tenant\Users\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Hash;

// Temporary route for testing - REMOVE IN PRODUCTION
Route::post('/test-login', function (Request $request) {
    $user = User::where('email', $request->email)->first();
    
    if (!$user || !Hash::check($request->password, $user->password)) {
        return response()->json(['message' => 'Invalid credentials'], 401);
    }
    
    $token = $user->createToken('test-token')->plainTextToken;
    
    return response()->json([
        'user' => $user,
        'token' => $token,
        'token_type' => 'Bearer'
    ]);
});

// Get student users for testing
Route::get('/test-users', function () {
    $students = User::where('type', 'student')->take(5)->get(['id', 'name', 'email']);
    $instructors = User::where('type', 'instructor')->take(3)->get(['id', 'name', 'email']);
    
    return response()->json([
        'students' => $students,
        'instructors' => $instructors,
        'note' => 'Default password for all users: password'
    ]);
});
