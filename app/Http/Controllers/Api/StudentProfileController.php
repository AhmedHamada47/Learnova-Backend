<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserType;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentProfileController extends Controller
{
    /**
     * Get detailed profile for a student
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function profile(Request $request): JsonResponse
    {
        // Get the authenticated user
        $student = $request->user();

        // Ensure we have a user
        if (!$student) {
            return response()->json(['success' => false, 'message' => 'User not authenticated'], 401);
        }

        // Get student info from the extra_info field
        $extraInfo = $student->extra_info ?? [];

        // Build the profile response
        $response = [
            'personal_info' => [
                'name' => $student->name,
                'student_id' => $extraInfo['student_id'] ?? null,
                'program' => $extraInfo['program'] ?? null,
                'concentration' => $extraInfo['concentration'] ?? null,
                'email' => $student->email,
                'phone' => $student->phone,
                'address' => $extraInfo['address'] ?? null,
                'avatar' => $student->avatar,
            ],
            'academic_progress' => [
                'current_gpa' => $extraInfo['current_gpa'] ?? null,
                'year_level' => $extraInfo['year_level'] ?? null,
                'completed_hours' => $extraInfo['completed_hours'] ?? null,
                'remaining_hours' => $extraInfo['remaining_hours'] ?? null,
            ],
            'dates' => [
                'expected_graduation' => $extraInfo['expected_graduation'] ?? null,
                'registration_date' => $extraInfo['registration_date'] ?? null,
            ],
            'academic_advisor' => $extraInfo['academic_advisor'] ?? null,
        ];

        return response()->json([
            'success' => true,
            'data' => $response
        ]);
    }
}
