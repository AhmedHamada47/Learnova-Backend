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
     * Get questions for an online exam based on student's current status.
     *
     * @param OnlineExam $exam
     * @return JsonResponse
     */
    public function getQuestions(OnlineExam $exam): JsonResponse
    {
        try {
            // Check if the current user can access questions for this exam
//            if (!\Gate::allows('accessQuestions', $exam)) {
//                return response()->json([
//                    'success' => false,
//                    'message' => __('examination.api.exam.unauthorized'),
//                    'data' => null,
//                ], 403);
//            }

            // Get the exam status
            $status = $this->examProgressService->getExamStatus($exam);

            // Handle unavailable status
            if ($status === 'unavailable' || $status === 'none') {
                return response()->json([
                    'success' => false,
                    'message' => __('examination.api.exam.not_available'),
                    'data' => [
                        'status' => $status,
                        'exam_id' => $exam->id,
                    ],
                ], 403);
            }

            // Generate questions based on status
            $questionData = $this->examProgressService->generateQuestionsForExam($exam, $status);

            // For start/retry status, create a new student session
            $studentAnswerIds = [];
            $passedExamId = null;

            if (in_array($status, ['start', 'retry'])) {
                $passedExam = $this->examProgressService->createStudentExamSession(
                    $exam,
                    $questionData['question_mark_pairs']
                );

                // Get the created student answer IDs
                $studentAnswers = $passedExam->onlineExamStudentAnswers;
                $studentAnswerIds = $studentAnswers->pluck('id')->toArray();
                $passedExamId = $passedExam->id;
            } else {
                // For continue/revision, use existing answer IDs
                $studentAnswerIds = $questionData['student_answer_ids'] ?? [];

                // Get the passed exam ID from the latest session
                // Use direct query since we removed the helper method
                $latestPassedExam = \App\Models\Tenant\Examination\OnlinePassedExam::where([
                    'user_id' => auth()->id(),
                    'online_exam_id' => $exam->id,
                ])->latest('id')->first();
                $passedExamId = $latestPassedExam?->id;
            }

            // Prepare response data with embedded student answer IDs
            $responseData = [
                'exam_id' => $exam->id,
                'exam_name' => $exam->name,
                'status' => $status,
                'passed_exam_id' => $passedExamId,
                'total_marks' => $questionData['total_marks'],
                'duration_in_seconds' => $exam->duration_in_seconds,
                'questions' => $questionData['questions'], // Student answer IDs now embedded within each question
                'question_mark_pairs' => $questionData['question_mark_pairs'],
                'exam_settings' => [
                    'show_correct_answers_directly' => $exam->show_correct_answers_directly,
                    'show_explanation' => $exam->show_explanation,
                    'show_student_answers_after_finish' => $exam->show_student_answers_after_finish,
                    'show_correct_answers_after_finish' => $exam->show_correct_answers_after_finish,
                ],
            ];

            return response()->json([
                'success' => true,
                'message' => __('examination.api.exam.questions_retrieved'),
                'data' => $responseData,
            ]);

        } catch (\Exception $e) {
            \Log::error('Error retrieving exam questions', [
                'exam_id' => $exam->id,
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => __('examination.api.exam.questions_error'),
                'data' => null,
            ], 500);
        }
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
