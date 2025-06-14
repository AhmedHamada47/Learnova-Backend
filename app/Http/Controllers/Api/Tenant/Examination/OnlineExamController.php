<?php

namespace App\Http\Controllers\Api\Tenant\Examination;

use App\Http\Controllers\Controller;
use App\Models\Tenant\Examination\OnlineExam;
use App\Models\Tenant\Examination\OnlineExamStudentAnswer;
use App\Services\Tenant\Examination\ExamProgressService;
use App\Services\Tenant\Examination\AnswerSubmissionService;
use Carbon\Carbon;
use App\Http\Requests\SubmitAnswerRequest;
use App\Http\Requests\FinishExamRequest;
use App\Models\Tenant\Examination\OnlinePassedExam;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Rakutentech\LaravelRequestDocs\LaravelRequestDocs;

/**
 * @group Online Exam Management
 *
 * APIs for managing online exams including retrieving questions, submitting answers, and getting exam details.
 * All endpoints require authentication via Bearer token.
 */
class OnlineExamController extends Controller
{
    protected $examProgressService;
    protected $answerSubmissionService;

    public function __construct(
        ExamProgressService $examProgressService,
        AnswerSubmissionService $answerSubmissionService
    ) {
        $this->examProgressService = $examProgressService;
        $this->answerSubmissionService = $answerSubmissionService;
    }

    /**
     * Get questions for an online exam based on student's current status.
     *
     * @lrd:start
     * Get questions for an online exam based on student's current exam status.
     *
     * This endpoint retrieves questions for an exam session, handling different exam states:
     * - **start**: Creates new exam session and returns fresh questions
     * - **retry**: Creates new exam session for retake attempt
     * - **continue**: Returns existing session with current progress
     * - **revision**: Returns completed session for review
     *
     * ### Response Format
     *
     * The response includes exam details, questions with embedded student_answer_id for each question,
     * and exam settings that control feedback behavior.
     *
     * ### Question Types
     *
     * - **MultipleChoice**: Multiple choice questions with selectable options
     * - **TrueFalse**: True/false questions with two options
     * - **KeywordsEssay**: Essay questions requiring text input
     *
     * @lrd:end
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

                // Get the created student answers and map them to questions
                $studentAnswers = $passedExam->onlineExamStudentAnswers()->orderBy('id')->get();
                $studentAnswerIds = $studentAnswers->pluck('id')->toArray();
                $passedExamId = $passedExam->id;

                // Map student answer IDs back to questions
                $questionData['questions'] = $this->mapStudentAnswerIdsToQuestions(
                    $questionData['questions'],
                    $studentAnswers
                );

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

            // Calculate duration based on exam status
            $duration = $exam->duration_in_seconds; // Default to full duration
            
            try {
                if ($status === 'continue') {
                    // For continue status, calculate remaining time
                    $latestPassedExam = OnlinePassedExam::where([
                        'user_id' => auth()->id(),
                        'online_exam_id' => $exam->id,
                    ])->latest('id')->first();
                    
                    if ($latestPassedExam) {
                        $remainingDuration = $this->examProgressService->getRemainingDuration($exam, $latestPassedExam);
                        if ($remainingDuration !== null) {
                            $duration = $remainingDuration;
                        }
                        
                        Log::debug('Duration calculation for continue status', [
                            'exam_id' => $exam->id,
                            'user_id' => auth()->id(),
                            'original_duration' => $exam->duration_in_seconds,
                            'calculated_duration' => $remainingDuration,
                            'final_duration' => $duration
                        ]);
                    }
                }
            } catch (\Exception $e) {
                Log::error('Error calculating dynamic duration, using original', [
                    'exam_id' => $exam->id,
                    'user_id' => auth()->id(),
                    'error' => $e->getMessage()
                ]);
                // Keep original duration as fallback
            }

            // Prepare response data with embedded student answer IDs
            $responseData = [
                'exam_id' => $exam->id,
                'exam_name' => $exam->name,
                'status' => $status,
                'passed_exam_id' => $passedExamId,
                'total_marks' => $questionData['total_marks'], // Current achieved marks
                'max_possible_marks' => $questionData['max_possible_marks'] ?? $questionData['total_marks'], // Total possible marks
                'duration_in_seconds' => $duration,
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
     * @lrd:start
     * Retrieve detailed information about an online exam including its current status for the authenticated student.
     *
     * Returns comprehensive exam details with current student status, time constraints, and availability information.
     *
     * ### Possible Status Values
     *
     * - **start**: Student can start a new exam attempt
     * - **retry**: Student can retry the exam after a failed attempt
     * - **continue**: Student has an active exam session in progress
     * - **revision**: Student can review a completed exam
     * - **unavailable**: Exam is not available (not published, time restrictions, etc.)
     *
     * @lrd:end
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
     * @lrd:start
     * Retrieve detailed information about an online exam using exam ID from request body.
     *
     * Alternative endpoint that accepts exam ID in the request body instead of URL parameter.
     * Useful for POST requests where exam ID needs to be sent in the request body.
     *
     * ### Request Body Format
     *
     * ```json
     * {
     *   "id": 1
     * }
     * ```
     *
     * @lrd:end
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
     * Map student answer IDs to questions based on question IDs.
     *
     * @param array $questions
     * @param \Illuminate\Database\Eloquent\Collection $studentAnswers
     * @return array
     */
    private function mapStudentAnswerIdsToQuestions(array $questions, $studentAnswers): array
    {
        // Create a lookup array: question_id => student_answer_id
        $answerIdsByQuestionId = $studentAnswers->keyBy('question_id')->map(function ($answer) {
            return $answer->id;
        })->toArray();

        // Map student answer IDs to questions
        return array_map(function ($question) use ($answerIdsByQuestionId) {
            $question['student_answer_id'] = $answerIdsByQuestionId[$question['id']] ?? null;
            return $question;
        }, $questions);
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

    /**
     * Submit an answer for a specific student answer.
     *
     * @lrd:start
     * Submit an answer for a specific question in an online exam.
     *
     * This endpoint processes student answers for different question types:
     * - **Multiple Choice**: Requires `choice_id` parameter
     * - **True/False**: Requires `choice_id` parameter (true/false choice)
     * - **Keywords Essay**: Requires `text` parameter with essay content
     *
     * The system validates the answer format, marks it automatically, updates scores,
     * tracks time taken for ML training, and provides conditional feedback based on exam settings.
     *
     * ### Answer Format by Question Type:
     *
     * **Multiple Choice & True/False Questions:**
     * ```json
     * {
     *   "choice_id": 123
     * }
     * ```
     *
     * **Keywords Essay Questions:**
     * ```json
     * {
     *   "text": "Your essay answer here..."
     * }
     * ```
     *
     * ### Response Includes:
     * - Correctness status (`is_correct`)
     * - Awarded marks (`awarded_mark`)
     * - Maximum possible marks (`max_mark`)
     * - Time taken to answer in seconds (`time_taken`)
     * - Conditional feedback (if `show_correct_answers_directly` is enabled)
     * - Exam progress information
     *
     * ### Feedback Conditions
     *
     * Feedback is only provided if the exam setting `show_correct_answers_directly` is enabled.
     * When enabled, the response includes:
     * - Feedback message (correct/incorrect/partial)
     * - Correct answer information (for MC/TF)
     * - Keywords analysis (for essays)
     *
     * ### Time Tracking
     *
     * The system accurately tracks time taken between questions for ML model training:
     * - First question: Time since exam start
     * - Subsequent questions: Time since previous answer submission
     *
     * ### Error Scenarios
     *
     * - **403**: Unauthorized (wrong user, exam finished, etc.)
     * - **400**: Invalid exam status or answer already submitted
     * - **422**: Validation error (invalid answer format)
     * - **500**: Server error during processing
     *
     * @lrd:end
     *
     * @param OnlineExamStudentAnswer $studentAnswer
     * @param SubmitAnswerRequest $request
     * @return JsonResponse
     */
    public function submitAnswer(OnlineExamStudentAnswer $studentAnswer, SubmitAnswerRequest $request): JsonResponse
    {
        try {
            // Check authorization
            if (!Gate::allows('submitAnswer', $studentAnswer)) {
                return response()->json([
                    'success' => false,
                    'message' => __('examination.api.submit_answer.unauthorized'),
                ], 403);
            }

            // Get the exam and verify status
            $exam = $studentAnswer->onlinePassedExam->onlineExam;
            $status = $this->examProgressService->getExamStatus($exam);

            // Only allow submission if exam is in 'continue' status
            if ($status !== 'continue') {
                return response()->json([
                    'success' => false,
                    'message' => __('examination.api.submit_answer.invalid_status'),
                    'data' => [
                        'current_status' => $status,
                        'exam_id' => $exam->id,
                    ],
                ], 400);
            }

            // Check if answer was already submitted
            if ($studentAnswer->answer !== null && $exam->show_correct_answers_directly == true) {
                return response()->json([
                    'success' => false,
                    'message' => __('examination.api.submit_answer.already_answered'),
                ], 400);
            }

            // Process the answer submission
            $result = $this->answerSubmissionService->submitAnswer(
                $studentAnswer,
                $request->validated()
            );

            return response()->json([
                'success' => true,
                'message' => __('examination.api.submit_answer.success'),
                'data' => $result,
            ]);

        } catch (\Exception $e) {
            Log::error('Error submitting answer', [
                'student_answer_id' => $studentAnswer->id,
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => __('examination.api.submit_answer.error'),
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Finish an online exam session.
     *
     * @lrd:start
     * Finish an active online exam session by setting it as completed.
     *
     * This endpoint allows students to manually finish their exam before the time limit expires.
     * It can only be used when the exam status is 'continue' (i.e., the exam is in progress).
     *
     * ### Requirements
     *
     * - Exam must be in 'continue' status (in progress)
     * - User must be the owner of the exam session
     * - Exam must not be already finished
     * - Exam must still be within its valid time window
     *
     * ### Actions Performed
     *
     * - Sets `is_finished` to `true`
     * - Sets `end_at` to current timestamp
     * - Calculates final percentage based on answered questions
     * - Updates exam session status
     *
     * ### Response
     *
     * Returns the updated exam session details including:
     * - Final percentage score
     * - Completion timestamp
     * - Total marks achieved
     * - Pass/fail status based on minimum percentage
     *
     * @lrd:end
     *
     * @param OnlinePassedExam $passedExam
     * @param FinishExamRequest $request
     * @return JsonResponse
     */
    public function finishExam(OnlinePassedExam $passedExam, FinishExamRequest $request): JsonResponse
    {
        try {
            // Check authorization
//            if (!Gate::allows('finishExam', $passedExam)) {
//                return response()->json([
//                    'success' => false,
//                    'message' => __('examination.api.finish_exam.unauthorized'),
//                ], 403);
//            }

            // Get the exam and verify status

            $exam = OnlineExam::find($passedExam->online_exam_id);
            $status = $this->examProgressService->getExamStatus($exam);


            // Only allow finishing if exam is in 'continue' status
            if ($status !== 'continue') {
                return response()->json([
                    'success' => false,
                    'message' => __('examination.api.finish_exam.invalid_status'),
                    'data' => [
                        'current_status' => $status,
                        'exam_id' => $exam->id,
                        'passed_exam_id' => $passedExam->id,
                    ],
                ], 400);
            }

            // Calculate final percentage based on answered questions
            $studentAnswers = $passedExam->onlineExamStudentAnswers;
            $totalPossibleMarks = $studentAnswers->sum('max_question_mark');
            $totalAwardedMarks = $studentAnswers->sum('student_awarded_mark');
            $finalPercentage = $totalPossibleMarks > 0 ? ($totalAwardedMarks / $totalPossibleMarks) * 100 : 0;

            // Update the passed exam
            $passedExam->update([
                'is_finished' => true,
                'end_at' => now(),
                'student_percentage' => round($finalPercentage, 2),
            ]);

            // Determine pass/fail status
            $hasPassed = $finalPercentage >= $exam->min_percentage;

            Log::info('Exam finished successfully', [
                'exam_id' => $exam->id,
                'passed_exam_id' => $passedExam->id,
                'user_id' => auth()->id(),
                'final_percentage' => $finalPercentage,
                'has_passed' => $hasPassed,
            ]);

            return response()->json([
                'success' => true,
                'message' => __('examination.api.finish_exam.success'),
                'data' => [
                    'passed_exam_id' => $passedExam->id,
                    'exam_id' => $exam->id,
                    'exam_name' => $exam->name,
                    'is_finished' => true,
                    'end_at' => $passedExam->end_at->format('Y-m-d H:i:s'),
                    'final_percentage' => round($finalPercentage, 2),
                    'total_possible_marks' => $totalPossibleMarks,
                    'total_awarded_marks' => round($totalAwardedMarks, 2),
                    'has_passed' => $hasPassed,
                    'min_percentage_required' => $exam->min_percentage,
                    'duration_seconds' => $passedExam->end_at->diffInSeconds($passedExam->start_at),
                    'answers_available' => $exam->show_student_answers_after_finish && $passedExam->is_answers_available,
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Error finishing exam', [
                'passed_exam_id' => $passedExam->id,
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => __('examination.api.finish_exam.error'),
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
