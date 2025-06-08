<?php

namespace App\Http\Controllers\Api\Tenant\Examination;

use App\Http\Controllers\Controller;
use App\Models\Tenant\Examination\OnlineExam;
use App\Models\Tenant\Examination\OnlineExamStudentAnswer;
use App\Services\Tenant\Examination\ExamProgressService;
use App\Services\Tenant\Examination\AnswerSubmissionService;
use App\Http\Requests\SubmitAnswerRequest;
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
     * Get available exams for authenticated student.
     * Only shows exams for courses the student is registered for.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getAvailableExams(Request $request): JsonResponse
    {
        try {
            $student = $request->user();
            if (!$student) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            // Get pagination parameters
            $perPage = $request->query('per_page', 10);
            $page = $request->query('page', 1);

            // Get filters
            $filters = [
                'course_id' => $request->query('course_id'),
                'exam_category_id' => $request->query('exam_category_id'),
                'status' => $request->query('status'), // upcoming, active, ended
                'search' => $request->query('search'),
            ];

            // Get student's registered course IDs
            $registeredCourseIds = StudentCourseEnrollment::where('user_id', $student->id)
                ->where('status', 'active')
                ->pluck('course_id')
                ->toArray();

            if (empty($registeredCourseIds)) {
                return response()->json([
                    'success' => true,
                    'message' => 'No registered courses found. Please register for courses first.',
                    'data' => [],
                    'pagination' => [
                        'total' => 0,
                        'per_page' => $perPage,
                        'current_page' => $page,
                        'last_page' => 0,
                    ]
                ]);
            }

            // Build query for available exams
            $query = OnlineExam::with([
                'educationLevel:id,name',
                'examCategory:id,name',
                'course:id,name,code'
            ])
                ->where('is_published', true)
                ->whereIn('course_id', $registeredCourseIds);

            // Apply filters
            if (!empty($filters['course_id'])) {
                $query->where('course_id', $filters['course_id']);
            }

            if (!empty($filters['exam_category_id'])) {
                $query->where('exam_category_id', $filters['exam_category_id']);
            }

            if (!empty($filters['search'])) {
                $query->where(function ($q) use ($filters) {
                    $q->where('name', 'like', "%{$filters['search']}%")
                        ->orWhere('description', 'like', "%{$filters['search']}%");
                });
            }

            // Apply status filter
            if (!empty($filters['status'])) {
                $now = Carbon::now();
                switch ($filters['status']) {
                    case 'upcoming':
                        $query->where('start_at', '>', $now);
                        break;
                    case 'active':
                        $query->where('start_at', '<=', $now)
                            ->where('end_at', '>=', $now);
                        break;
                    case 'ended':
                        $query->where('end_at', '<', $now);
                        break;
                }
            }

            // Get paginated results
            $exams = $query->orderBy('start_at', 'asc')
                ->paginate($perPage, ['*'], 'page', $page);

            // Transform the data - simplified version with only required fields
            $transformedExams = $exams->getCollection()->map(function ($exam) {
                return [
                    'name' => $exam->name,
                    'description' => $exam->description,
                    'question_number' => $exam->question_number,
                    'duration_formatted' => $this->formatDuration($exam->duration_in_seconds),
                    'allowed_chances' => $exam->allowed_chances,
                    'course' => [
                        'name' => $exam->course->name,
                    ],
                    'education_level' => [
                        'name' => $exam->educationLevel->name,
                    ],
                    'exam_category' => [
                        'name' => $exam->examCategory->name,
                    ],
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $transformedExams,
                'pagination' => [
                    'total' => $exams->total(),
                    'per_page' => $exams->perPage(),
                    'current_page' => $exams->currentPage(),
                    'last_page' => $exams->lastPage(),
                    'from' => $exams->firstItem(),
                    'to' => $exams->lastItem(),
                ],
                'filters_applied' => array_filter($filters),
                'registered_courses_count' => count($registeredCourseIds),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving available exams: ' . $e->getMessage(),
                'data' => [],
            ], 500);
        }
    }


    /**
     * Get available exams grouped by course.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getAvailableExamsByCourse(Request $request): JsonResponse
    {
        try {
            $student = $request->user();
            if (!$student) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            // Get student's registered course IDs
            $registeredCourseIds = StudentCourseEnrollment::where('user_id', $student->id)
                ->where('status', 'active')
                ->pluck('course_id')
                ->toArray();

            if (empty($registeredCourseIds)) {
                return response()->json([
                    'success' => true,
                    'message' => 'No registered courses found.',
                    'data' => []
                ]);
            }

            // Get exams grouped by course
            $exams = OnlineExam::with([
                'educationLevel:id,name',
                'examCategory:id,name',
                'course:id,name,code'
            ])
                ->where('is_published', true)
                ->whereIn('course_id', $registeredCourseIds)
                ->orderBy('course_id')
                ->orderBy('start_at', 'asc')
                ->get();

            // Group exams by course
            $examsByCourse = $exams->groupBy('course_id')->map(function ($courseExams, $courseId) {
                $firstExam = $courseExams->first();

                return [
                    'course' => [
                        'id' => $firstExam->course->id,
                        'name' => $firstExam->course->name,
                        'code' => $firstExam->course->code,
                    ],
                    'exams_count' => $courseExams->count(),
                    'exams' => $courseExams->map(function ($exam) {
                        $status = $this->examProgressService->getExamStatus($exam);

                        return [
                            'id' => $exam->id,
                            'name' => $exam->name,
                            'description' => $exam->description,
                            'question_number' => $exam->question_number,
                            'duration_formatted' => $this->formatDuration($exam->duration_in_seconds),
                            'start_at_formatted' => $exam->start_at?->format('M d, Y \a\t H:i'),
                            'end_at_formatted' => $exam->end_at?->format('M d, Y \a\t H:i'),
                            'status' => $status,
                            'can_take_exam' => $this->canStudentTakeExam($exam, $status),
                        ];
                    })->values()
                ];
            })->values();

            return response()->json([
                'success' => true,
                'data' => $examsByCourse,
                'total_courses' => $examsByCourse->count(),
                'total_exams' => $exams->count(),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving exams by course: ' . $e->getMessage(),
                'data' => [],
            ], 500);
        }
    }


    /**
     * Get student's exam statistics.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getExamStatistics(Request $request): JsonResponse
    {
        try {
            $student = $request->user();
            if (!$student) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            // Get student's registered course IDs
            $registeredCourseIds = StudentCourseEnrollment::where('user_id', $student->id)
                ->where('status', 'active')
                ->pluck('course_id')
                ->toArray();

            if (empty($registeredCourseIds)) {
                return response()->json([
                    'success' => true,
                    'data' => [
                        'total_available_exams' => 0,
                        'upcoming_exams' => 0,
                        'active_exams' => 0,
                        'ended_exams' => 0,
                        'registered_courses' => 0,
                    ]
                ]);
            }

            $now = Carbon::now();

            // Get all available exams for student
            $allExams = OnlineExam::where('is_published', true)
                ->whereIn('course_id', $registeredCourseIds)
                ->get();

            $totalExams = $allExams->count();
            $upcomingExams = $allExams->where('start_at', '>', $now)->count();
            $activeExams = $allExams->where('start_at', '<=', $now)
                ->where('end_at', '>=', $now)->count();
            $endedExams = $allExams->where('end_at', '<', $now)->count();

            return response()->json([
                'success' => true,
                'data' => [
                    'total_available_exams' => $totalExams,
                    'upcoming_exams' => $upcomingExams,
                    'active_exams' => $activeExams,
                    'ended_exams' => $endedExams,
                    'registered_courses' => count($registeredCourseIds),
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving exam statistics: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get completed exams for authenticated student.
     * Shows both online and offline exams that the student has completed.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getCompletedExams(Request $request): JsonResponse
    {
        try {
            $student = $request->user();
            if (!$student) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            // Get pagination parameters
            $perPage = $request->query('per_page', 10);
            $page = $request->query('page', 1);

            // Get filters
            $filters = [
                'course_id' => $request->query('course_id'),
                'exam_type' => $request->query('exam_type'), // online, offline, all
                'status' => $request->query('status'), // passed, failed, all
                'search' => $request->query('search'),
            ];

            $completedExams = collect();

            // Get completed online exams
            if (!$filters['exam_type'] || $filters['exam_type'] === 'online' || $filters['exam_type'] === 'all') {
                $onlineExams = $this->getCompletedOnlineExams($student, $filters);
                $completedExams = $completedExams->merge($onlineExams);
            }

            // Get completed offline exams
            if (!$filters['exam_type'] || $filters['exam_type'] === 'offline' || $filters['exam_type'] === 'all') {
                $offlineExams = $this->getCompletedOfflineExams($student, $filters);
                $completedExams = $completedExams->merge($offlineExams);
            }

            // Sort by completion date (most recent first)
            $completedExams = $completedExams->sortByDesc('completed_at')->values();

            // Apply status filter if specified
            if (!empty($filters['status']) && $filters['status'] !== 'all') {
                $completedExams = $completedExams->filter(function ($exam) use ($filters) {
                    return $exam['status'] === $filters['status'];
                });
            }

            // Manual pagination
            $total = $completedExams->count();
            $offset = ($page - 1) * $perPage;
            $paginatedExams = $completedExams->slice($offset, $perPage)->values();

            return response()->json([
                'success' => true,
                'data' => $paginatedExams,
                'pagination' => [
                    'total' => $total,
                    'per_page' => $perPage,
                    'current_page' => $page,
                    'last_page' => ceil($total / $perPage),
                    'from' => $offset + 1,
                    'to' => min($offset + $perPage, $total),
                ],
                'filters_applied' => array_filter($filters),
                'summary' => [
                    'total_completed' => $total,
                    'passed_count' => $completedExams->where('status', 'passed')->count(),
                    'failed_count' => $completedExams->where('status', 'failed')->count(),
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving completed exams: ' . $e->getMessage(),
                'data' => [],
            ], 500);
        }
    }


    /**
     * Get detailed results for a specific exam attempt.
     *
     * @param Request $request
     * @param int $examId
     * @param int $attemptId
     * @return JsonResponse
     */
    public function getExamResults(Request $request, int $examId, int $attemptId): JsonResponse
    {
        try {
            $student = $request->user();
            if (!$student) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            // Find the online passed exam
            $passedExam = \App\Models\Tenant\Examination\OnlinePassedExam::with([
                'onlineExam.course:id,name,code',
                'onlineExam.educationLevel:id,name',
                'onlineExam.examCategory:id,name',
                'semester:id,name'
            ])
                ->where('id', $attemptId)
                ->where('user_id', $student->id)
                ->where('online_exam_id', $examId)
                ->first();

            if (!$passedExam) {
                return response()->json([
                    'success' => false,
                    'message' => 'Exam attempt not found or you do not have access to it.',
                    'data' => null,
                ], 404);
            }

            // Check if student is registered for this course
            $isRegistered = StudentCourseEnrollment::where('user_id', $student->id)
                ->where('course_id', $passedExam->onlineExam->course_id)
                ->where('status', 'active')
                ->exists();

            if (!$isRegistered) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not registered for this course.',
                    'data' => null,
                ], 403);
            }

            $exam = $passedExam->onlineExam;
            $isPassed = $passedExam->student_percentage >= $exam->min_percentage;

            // Prepare response data
            $data = [
                'attempt_id' => $passedExam->id,
                'exam' => [
                    'id' => $exam->id,
                    'name' => $exam->name,
                    'description' => $exam->description,
                    'question_number' => $exam->question_number,
                    'duration_formatted' => $this->formatDuration($exam->duration_in_seconds),
                    'min_percentage' => $exam->min_percentage,
                    'course' => [
                        'id' => $exam->course->id,
                        'name' => $exam->course->name,
                        'code' => $exam->course->code,
                    ],
                    'education_level' => [
                        'id' => $exam->educationLevel->id,
                        'name' => $exam->educationLevel->name,
                    ],
                    'exam_category' => [
                        'id' => $exam->examCategory->id,
                        'name' => $exam->examCategory->name,
                    ],
                ],
                'results' => [
                    'student_percentage' => round($passedExam->student_percentage, 2),
                    'status' => $isPassed ? 'passed' : 'failed',
                    'is_passed' => $isPassed,
                    'current_chance' => $passedExam->current_student_chance,
                    'total_chances' => $passedExam->student_total_chance,
                    'is_finished' => $passedExam->is_finished,
                    'started_at' => $passedExam->start_at?->format('Y-m-d H:i:s'),
                    'completed_at' => $passedExam->end_at?->format('Y-m-d H:i:s'),
                    'started_at_formatted' => $passedExam->start_at?->format('M d, Y \a\t H:i'),
                    'completed_at_formatted' => $passedExam->end_at?->format('M d, Y \a\t H:i'),
                    'duration_taken' => $this->calculateExamDuration($passedExam),
                ],
                'semester' => [
                    'id' => $passedExam->semester->id,
                    'name' => $passedExam->semester->name,
                ],
                'can_view_answers' => $this->canViewAnswers($exam, $passedExam),
                'can_view_correct_answers' => $this->canViewCorrectAnswers($exam, $passedExam),
            ];

            return response()->json([
                'success' => true,
                'data' => $data,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving exam results: ' . $e->getMessage(),
                'data' => null,
            ], 500);
        }
    }

    /**
     * Get student answers for a specific exam attempt.
     *
     * @param Request $request
     * @param int $examId
     * @param int $attemptId
     * @return JsonResponse
     */
    public function getExamAnswers(Request $request, int $examId, int $attemptId): JsonResponse
    {
        try {
            $student = $request->user();
            if (!$student) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            // Find the online passed exam
            $passedExam = \App\Models\Tenant\Examination\OnlinePassedExam::with('onlineExam')
                ->where('id', $attemptId)
                ->where('user_id', $student->id)
                ->where('online_exam_id', $examId)
                ->first();

            if (!$passedExam) {
                return response()->json([
                    'success' => false,
                    'message' => 'Exam attempt not found or you do not have access to it.',
                    'data' => null,
                ], 404);
            }

            $exam = $passedExam->onlineExam;

            // Check permissions to view answers
            if (!$this->canViewAnswers($exam, $passedExam)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not allowed to view answers for this exam.',
                    'data' => null,
                ], 403);
            }

            // Get student answers with questions and choices
            $studentAnswers = \App\Models\Tenant\Examination\OnlineExamStudentAnswer::with([
                'question:id,name,text,type,explanation_text',
                'question.choices:id,question_id,text,is_correct'
            ])
                ->where('online_passed_exam_id', $passedExam->id)
                ->where('user_id', $student->id)
                ->orderBy('id')
                ->get();

            $showCorrectAnswers = $this->canViewCorrectAnswers($exam, $passedExam);

            // Transform answers data
            $transformedAnswers = $studentAnswers->map(function ($answer, $index) use ($showCorrectAnswers) {
                $questionData = [
                    'question_number' => $index + 1,
                    'question_id' => $answer->question->id,
                    'question_text' => $answer->question->text,
                    'question_name' => $answer->question->name,
                    'question_type' => $answer->question->type,
                    'student_answer' => $answer->answer,
                    'is_correct' => $answer->is_correct,
                    'student_awarded_mark' => $answer->student_awarded_mark,
                    'max_question_mark' => $answer->max_question_mark,
                    'time_taken_seconds' => $answer->time_taken_to_answer,
                    'time_taken_formatted' => $this->formatDuration($answer->time_taken_to_answer),
                ];

                // Add choices and correct answers if allowed
                if ($showCorrectAnswers && $answer->question->choices) {
                    $questionData['choices'] = $answer->question->choices->map(function ($choice) {
                        return [
                            'id' => $choice->id,
                            'text' => $choice->text,
                            'is_correct' => $choice->is_correct,
                        ];
                    });

                    $questionData['correct_answer'] = $answer->question->choices
                        ->where('is_correct', true)
                        ->pluck('text')
                        ->toArray();

                    if ($answer->question->explanation_text) {
                        $questionData['explanation'] = $answer->question->explanation_text;
                    }
                } else {
                    // Hide correct answers but show choices without revealing which is correct
                    if ($answer->question->choices) {
                        $questionData['choices'] = $answer->question->choices->map(function ($choice) {
                            return [
                                'id' => $choice->id,
                                'text' => $choice->text,
                            ];
                        });
                    }
                }

                return $questionData;
            });

            // Calculate summary statistics
            $totalQuestions = $studentAnswers->count();
            $correctAnswers = $studentAnswers->where('is_correct', true)->count();
            $totalMarks = $studentAnswers->sum('student_awarded_mark');
            $maxMarks = $studentAnswers->sum('max_question_mark');

            return response()->json([
                'success' => true,
                'data' => [
                    'exam' => [
                        'id' => $exam->id,
                        'name' => $exam->name,
                    ],
                    'attempt_summary' => [
                        'total_questions' => $totalQuestions,
                        'correct_answers' => $correctAnswers,
                        'incorrect_answers' => $totalQuestions - $correctAnswers,
                        'accuracy_percentage' => $totalQuestions > 0 ? round(($correctAnswers / $totalQuestions) * 100, 2) : 0,
                        'total_marks' => $totalMarks,
                        'max_marks' => $maxMarks,
                        'marks_percentage' => $maxMarks > 0 ? round(($totalMarks / $maxMarks) * 100, 2) : 0,
                    ],
                    'questions_and_answers' => $transformedAnswers,
                    'show_correct_answers' => $showCorrectAnswers,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving exam answers: ' . $e->getMessage(),
                'data' => null,
            ], 500);
        }
    }
}
