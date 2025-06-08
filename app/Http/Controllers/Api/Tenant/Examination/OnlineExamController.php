<?php

namespace App\Http\Controllers\Api\Tenant\Examination;

use App\Http\Controllers\Controller;
use App\Models\Tenant\Examination\OnlineExam;
use App\Services\Tenant\Examination\ExamProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OnlineExamController extends Controller
{
    protected $examProgressService;

    public function __construct(ExamProgressService $examProgressService)
    {
        $this->examProgressService = $examProgressService;
    }

    /**
     * Get online exam details with status (using ID from URL).
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function getExam(Request $request, int $id): JsonResponse
    {
        return $this->retrieveExamDetails($id);
    }

    /**
     * Get online exam details with status (using ID from request body).
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getExamById(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => 'required|integer|exists:online_exams,id',
        ]);

        return $this->retrieveExamDetails($validated['id']);
    }
    
    /**
     * Retrieve exam details by ID.
     *
     * @param int $id
     * @return JsonResponse
     */
    private function retrieveExamDetails(int $id): JsonResponse
    {
        try {
            // Find the exam with related data to avoid N+1 queries
            $exam = OnlineExam::with([
                'educationLevel:id,name', 
                'examCategory:id,name', 
                'course:id,name'
            ])->findOrFail($id);

            // Get the exam status
            $status = $this->examProgressService->getExamStatus($exam);
            
            // Get the action preference for the status
            $actionPreferences = $this->examProgressService->getActionPreferences();
            $actionPreference = $actionPreferences[$status] ?? $actionPreferences['none'];

            // Prepare response data
            $data = [
                'id' => $exam->id,
                'name' => $exam->name,
                'description' => $exam->description,
                'question_number' => $exam->question_number,
                'duration_in_seconds' => $exam->duration_in_seconds,
                'allowed_chances' => $exam->allowed_chances,
                'min_percentage' => $exam->min_percentage,
                'is_published' => $exam->is_published,
                'start_at' => $exam->start_at?->format('Y-m-d H:i:s'),
                'end_at' => $exam->end_at?->format('Y-m-d H:i:s'),
                'course' => [
                    'id' => $exam->course->id,
                    'name' => $exam->course->name,
                ],
                'education_level' => [
                    'id' => $exam->educationLevel->id,
                    'name' => $exam->educationLevel->name,
                ],
                'exam_category' => [
                    'id' => $exam->examCategory->id,
                    'name' => $exam->examCategory->name,
                ],
                'status' => $status,
                'status_info' => $actionPreference,
            ];

            return response()->json([
                'success' => true,
                'data' => $data,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving exam: ' . $e->getMessage(),
                'data' => null,
            ], 500);
        }
    }
}
