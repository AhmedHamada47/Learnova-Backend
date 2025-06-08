<?php

namespace App\Http\Controllers\Api\Tenant\Examination;

use App\Http\Controllers\Controller;
use App\Models\Tenant\Examination\OnlineExam;
use App\Models\Tenant\Education\StudentCourseEnrollment;
use App\Services\Tenant\Examination\ExamProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class OnlineExamController extends Controller
{
    protected $examProgressService;

    public function __construct(ExamProgressService $examProgressService)
    {
        $this->examProgressService = $examProgressService;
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

            // Transform the data
            $transformedExams = $exams->getCollection()->map(function ($exam) {
                $status = $this->examProgressService->getExamStatus($exam);
                $actionPreferences = $this->examProgressService->getActionPreferences();
                $actionPreference = $actionPreferences[$status] ?? $actionPreferences['none'];

                return [
                    'id' => $exam->id,
                    'name' => $exam->name,
                    'description' => $exam->description,
                    'question_number' => $exam->question_number,
                    'duration_in_seconds' => $exam->duration_in_seconds,
                    'duration_formatted' => $this->formatDuration($exam->duration_in_seconds),
                    'allowed_chances' => $exam->allowed_chances,
                    'min_percentage' => $exam->min_percentage,
                    'start_at' => $exam->start_at?->format('Y-m-d H:i:s'),
                    'end_at' => $exam->end_at?->format('Y-m-d H:i:s'),
                    'start_at_formatted' => $exam->start_at?->format('M d, Y \a\t H:i'),
                    'end_at_formatted' => $exam->end_at?->format('M d, Y \a\t H:i'),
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
                    'status' => $status,
                    'status_info' => $actionPreference,
                    'can_take_exam' => $this->canStudentTakeExam($exam, $status),
                    'time_until_start' => $this->getTimeUntilStart($exam),
                    'time_until_end' => $this->getTimeUntilEnd($exam),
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
     * Get exam details with status (using ID from URL).
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function getExam(Request $request, int $id): JsonResponse
    {
        $student = $request->user();
        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated'
            ], 401);
        }

        return $this->retrieveExamDetails($id, $student);
    }

    /**
     * Get exam details with status (using ID from request body).
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getExamById(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => 'required|integer|exists:online_exams,id',
        ]);

        $student = $request->user();
        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated'
            ], 401);
        }

        return $this->retrieveExamDetails($validated['id'], $student);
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
     * Get exam questions for a specific exam.
     * Only available to students registered for the course.
     *
     * @param Request $request
     * @param int $examId
     * @return JsonResponse
     */
    public function getQuestions(Request $request, int $examId): JsonResponse
    {
        try {
            $student = $request->user();
            if (!$student) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            // Find the exam
            $exam = OnlineExam::with(['course:id,name,code'])->findOrFail($examId);

            // Check if student is registered for this course
            $isRegistered = StudentCourseEnrollment::where('user_id', $student->id)
                ->where('course_id', $exam->course_id)
                ->where('status', 'active')
                ->exists();

            if (!$isRegistered) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not registered for this course.',
                ], 403);
            }

            // Check if exam is available (published and within time window)
            $status = $this->examProgressService->getExamStatus($exam);
            if (!$this->canStudentTakeExam($exam, $status)) {
                return response()->json([
                    'success' => false,
                    'message' => 'This exam is not currently available.',
                    'exam_status' => $status,
                ], 403);
            }

            // Get exam questions with choices
            $questions = \App\Models\Tenant\Examination\OnlineExamQuestion::with([
                'question:id,name,text,type,explanation_text',
                'question.choices:id,question_id,text'
            ])
            ->where('online_exam_id', $examId)
            ->orderBy('question_order')
            ->get();

            // Transform questions data (hide correct answers during exam)
            $transformedQuestions = $questions->map(function ($examQuestion, $index) {
                $question = $examQuestion->question;
                
                return [
                    'id' => $question->id,
                    'question_number' => $index + 1,
                    'question_order' => $examQuestion->question_order,
                    'name' => $question->name,
                    'text' => $question->text,
                    'type' => $question->type,
                    'question_mark' => $examQuestion->question_mark,
                    'choices' => $question->choices ? $question->choices->map(function ($choice) {
                        return [
                            'id' => $choice->id,
                            'text' => $choice->text,
                            // Don't reveal correct answers during exam
                        ];
                    }) : [],
                ];
            });

            return response()->json([
                'success' => true,
                'data' => [
                    'exam' => [
                        'id' => $exam->id,
                        'name' => $exam->name,
                        'description' => $exam->description,
                        'duration_in_seconds' => $exam->duration_in_seconds,
                        'duration_formatted' => $this->formatDuration($exam->duration_in_seconds),
                        'question_number' => $exam->question_number,
                        'total_marks' => $questions->sum('question_mark'),
                    ],
                    'questions' => $transformedQuestions,
                    'total_questions' => $questions->count(),
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving exam questions: ' . $e->getMessage(),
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
    
    /**
     * Retrieve exam details by ID and validate student access.
     *
     * @param int $id
     * @param object $student
     * @return JsonResponse
     */
    private function retrieveExamDetails(int $id, object $student): JsonResponse
    {
        try {
            // Find the exam with related data
            $exam = OnlineExam::with([
                'educationLevel:id,name', 
                'examCategory:id,name', 
                'course:id,name,code'
            ])->findOrFail($id);

            // Check if student is registered for this course
            $isRegistered = StudentCourseEnrollment::where('user_id', $student->id)
                ->where('course_id', $exam->course_id)
                ->where('status', 'active')
                ->exists();

            if (!$isRegistered) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not registered for this course. Please register first to access this exam.',
                    'data' => null,
                ], 403);
            }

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
                'duration_formatted' => $this->formatDuration($exam->duration_in_seconds),
                'allowed_chances' => $exam->allowed_chances,
                'min_percentage' => $exam->min_percentage,
                'is_published' => $exam->is_published,
                'start_at' => $exam->start_at?->format('Y-m-d H:i:s'),
                'end_at' => $exam->end_at?->format('Y-m-d H:i:s'),
                'start_at_formatted' => $exam->start_at?->format('M d, Y \a\t H:i'),
                'end_at_formatted' => $exam->end_at?->format('M d, Y \a\t H:i'),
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
                'status' => $status,
                'status_info' => $actionPreference,
                'can_take_exam' => $this->canStudentTakeExam($exam, $status),
                'is_registered_for_course' => $isRegistered,
                'time_until_start' => $this->getTimeUntilStart($exam),
                'time_until_end' => $this->getTimeUntilEnd($exam),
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
     * Format duration from seconds to human readable format.
     *
     * @param int $seconds
     * @return string
     */
    private function formatDuration(int $seconds): string
    {
        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $remainingSeconds = $seconds % 60;

        if ($hours > 0) {
            return sprintf('%d:%02d:%02d', $hours, $minutes, $remainingSeconds);
        }
        
        return sprintf('%d:%02d', $minutes, $remainingSeconds);
    }

    /**
     * Check if student can take the exam based on status.
     *
     * @param OnlineExam $exam
     * @param string $status
     * @return bool
     */
    private function canStudentTakeExam(OnlineExam $exam, string $status): bool
    {
        $now = Carbon::now();
        
        // Basic checks
        if (!$exam->is_published) {
            return false;
        }

        if ($exam->start_at && $exam->start_at > $now) {
            return false;
        }

        if ($exam->end_at && $exam->end_at < $now) {
            return false;
        }

        // Check if within time window
        if ($exam->start_at && $exam->end_at) {
            return $now >= $exam->start_at && $now <= $exam->end_at;
        }

        return true;
    }

    /**
     * Get time until exam starts.
     *
     * @param OnlineExam $exam
     * @return string|null
     */
    private function getTimeUntilStart(OnlineExam $exam): ?string
    {
        if (!$exam->start_at) {
            return null;
        }

        $now = Carbon::now();
        if ($exam->start_at <= $now) {
            return null;
        }

        return $exam->start_at->diffForHumans($now);
    }

    /**
     * Get time until exam ends.
     *
     * @param OnlineExam $exam
     * @return string|null
     */
    private function getTimeUntilEnd(OnlineExam $exam): ?string
    {
        if (!$exam->end_at) {
            return null;
        }

        $now = Carbon::now();
        if ($exam->end_at <= $now) {
            return null;
        }

        return $exam->end_at->diffForHumans($now);
    }

    /**
     * Get completed online exams for student.
     *
     * @param object $student
     * @param array $filters
     * @return \Illuminate\Support\Collection
     */
    private function getCompletedOnlineExams(object $student, array $filters): \Illuminate\Support\Collection
    {
        $query = \App\Models\Tenant\Examination\OnlinePassedExam::with([
            'onlineExam.course:id,name,code',
            'onlineExam.educationLevel:id,name',
            'onlineExam.examCategory:id,name',
            'semester:id,name'
        ])
        ->where('user_id', $student->id)
        ->where('is_finished', true);

        // Apply course filter
        if (!empty($filters['course_id'])) {
            $query->whereHas('onlineExam', function ($q) use ($filters) {
                $q->where('course_id', $filters['course_id']);
            });
        }

        // Apply search filter
        if (!empty($filters['search'])) {
            $query->whereHas('onlineExam', function ($q) use ($filters) {
                $q->where('name', 'like', "%{$filters['search']}%")
                  ->orWhere('description', 'like', "%{$filters['search']}%");
            });
        }

        $passedExams = $query->get();

        return $passedExams->map(function ($passedExam) {
            $exam = $passedExam->onlineExam;
            $isPassed = $passedExam->student_percentage >= $exam->min_percentage;

            return [
                'id' => $passedExam->id,
                'exam_id' => $exam->id,
                'exam_name' => $exam->name,
                'exam_type' => 'online',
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
                'semester' => [
                    'id' => $passedExam->semester->id,
                    'name' => $passedExam->semester->name,
                ],
                'student_percentage' => round($passedExam->student_percentage, 2),
                'min_percentage' => $exam->min_percentage,
                'status' => $isPassed ? 'passed' : 'failed',
                'is_passed' => $isPassed,
                'attempt_number' => $passedExam->current_student_chance,
                'total_attempts' => $passedExam->student_total_chance,
                'completed_at' => $passedExam->end_at?->format('Y-m-d H:i:s'),
                'completed_at_formatted' => $passedExam->end_at?->format('M d, Y \a\t H:i'),
                'duration_taken' => $this->calculateExamDuration($passedExam),
                'can_view_answers' => $this->canViewAnswers($exam, $passedExam),
            ];
        });
    }

    /**
     * Get completed offline exams for student.
     *
     * @param object $student
     * @param array $filters
     * @return \Illuminate\Support\Collection
     */
    private function getCompletedOfflineExams(object $student, array $filters): \Illuminate\Support\Collection
    {
        $query = \App\Models\Tenant\Examination\OfflineExamStudentAnswer::with([
            'offlineExamModel.offlineExam.course:id,name,code',
            'offlineExamModel.offlineExam.educationLevel:id,name',
            'offlineExamModel.offlineExam.examCategory:id,name'
        ])
        ->where('user_id', $student->id);

        // Apply course filter
        if (!empty($filters['course_id'])) {
            $query->whereHas('offlineExamModel.offlineExam', function ($q) use ($filters) {
                $q->where('course_id', $filters['course_id']);
            });
        }

        // Apply search filter
        if (!empty($filters['search'])) {
            $query->whereHas('offlineExamModel.offlineExam', function ($q) use ($filters) {
                $q->where('name', 'like', "%{$filters['search']}%")
                  ->orWhere('description', 'like', "%{$filters['search']}%");
            });
        }

        $offlineAnswers = $query->get();

        return $offlineAnswers->map(function ($answer) {
            $exam = $answer->offlineExamModel->offlineExam;
            $totalMarks = $exam->total_marks ?? 100; // Fallback if total_marks not set
            $percentage = $totalMarks > 0 ? ($answer->student_awarded_mark / $totalMarks) * 100 : 0;
            $isPassed = $percentage >= ($exam->min_percentage ?? 50);

            return [
                'id' => $answer->id,
                'exam_id' => $exam->id,
                'exam_name' => $exam->name,
                'exam_type' => 'offline',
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
                'student_percentage' => round($percentage, 2),
                'min_percentage' => $exam->min_percentage ?? 50,
                'status' => $isPassed ? 'passed' : 'failed',
                'is_passed' => $isPassed,
                'student_awarded_mark' => $answer->student_awarded_mark,
                'total_marks' => $totalMarks,
                'completed_at' => $answer->created_at?->format('Y-m-d H:i:s'),
                'completed_at_formatted' => $answer->created_at?->format('M d, Y \a\t H:i'),
                'can_view_answers' => false, // Offline exams typically don't show detailed answers
            ];
        });
    }

    /**
     * Calculate exam duration taken by student.
     *
     * @param object $passedExam
     * @return string|null
     */
    private function calculateExamDuration(object $passedExam): ?string
    {
        if (!$passedExam->start_at || !$passedExam->end_at) {
            return null;
        }

        $duration = $passedExam->start_at->diffInSeconds($passedExam->end_at);
        return $this->formatDuration($duration);
    }

    /**
     * Check if student can view their answers.
     *
     * @param object $exam
     * @param object $passedExam
     * @return bool
     */
    private function canViewAnswers(object $exam, object $passedExam): bool
    {
        // Can view if exam allows it and exam is finished
        return $exam->show_student_answers_after_finish && $passedExam->is_finished;
    }

    /**
     * Check if student can view correct answers.
     *
     * @param object $exam
     * @param object $passedExam
     * @return bool
     */
    private function canViewCorrectAnswers(object $exam, object $passedExam): bool
    {
        // Can view correct answers if exam allows it and exam is finished
        return ($exam->show_correct_answers_after_finish || $exam->show_correct_answers_directly) 
               && $passedExam->is_finished;
    }
}
