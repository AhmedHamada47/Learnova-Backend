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

/**
 * @LRDpriority 1
 * @LRDgroup Examination APIs
 */
class GetExamsController extends Controller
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
     * @LRDpriority 1
     * @LRDdescription Gets available exams for student with simplified response structure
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
     * @LRDpriority 2
     * @LRDdescription Gets available exams organized by course with simplified structure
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

            // Group exams by course - simplified structure
            $examsByCourse = $exams->groupBy('course_id')->map(function ($courseExams, $courseId) {
                $firstExam = $courseExams->first();

                return [
                    'course' => [
                        'name' => $firstExam->course->name,
                    ],
                    'exams_count' => $courseExams->count(),
                    'exams' => $courseExams->map(function ($exam) {
                        return [
                            'name' => $exam->name,
                            'description' => $exam->description,
                            'question_number' => $exam->question_number,
                            'duration_formatted' => $this->formatDuration($exam->duration_in_seconds),
                            'allowed_chances' => $exam->allowed_chances,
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
     * @LRDpriority 3
     * @LRDdescription Gets statistical information about student's exams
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
     * @LRDpriority 4
     * @LRDdescription Gets student's completed exams with simplified response structure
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
     * @LRDpriority 5
     * @LRDdescription Gets detailed results for a specific exam attempt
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

            // Prepare response data - simplified structure
            $data = [
                'exam_name' => $exam->name,
                'course' => [
                    'name' => $exam->course->name,
                ],
                'education_level' => [
                    'name' => $exam->educationLevel->name,
                ],
                'exam_category' => [
                    'name' => $exam->examCategory->name,
                ],
                'semester' => [
                    'name' => $passedExam->semester->name,
                ],
                'student_percentage' => round($passedExam->student_percentage, 0),
                'status' => $isPassed ? 'passed' : 'failed',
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
     * @LRDpriority 6
     * @LRDdescription Gets student answers for a specific exam attempt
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

            // Transform answers data - simplified structure
            $transformedAnswers = $studentAnswers->map(function ($answer, $index) use ($showCorrectAnswers) {
                $questionData = [
                    'question_number' => $index + 1,
                    'question_text' => $answer->question->text,
                    'student_answer' => $answer->answer,
                    'is_correct' => $answer->is_correct,
                    'choices' => $answer->question->choices ? $answer->question->choices->map(function ($choice) use ($showCorrectAnswers) {
                        $choiceData = [
                            'text' => $choice->text,
                        ];
                        
                        if ($showCorrectAnswers) {
                            $choiceData['is_correct'] = $choice->is_correct;
                        }
                        
                        return $choiceData;
                    }) : [],
                ];

                return $questionData;
            });

            // Calculate summary statistics
            $totalQuestions = $studentAnswers->count();
            $correctAnswers = $studentAnswers->where('is_correct', true)->count();

            return response()->json([
                'success' => true,
                'data' => [
                    'exam_name' => $exam->name,
                    'summary' => [
                        'total_questions' => $totalQuestions,
                        'correct_answers' => $correctAnswers,
                        'accuracy_percentage' => $totalQuestions > 0 ? round(($correctAnswers / $totalQuestions) * 100, 0) : 0,
                    ],
                    'questions_and_answers' => $transformedAnswers,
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

    // Helper methods

    /**
     * Format duration from seconds to human readable format.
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
     * Get completed online exams for student.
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
                    'name' => $exam->course->name,
                ],
                'education_level' => [
                    'name' => $exam->educationLevel->name,
                ],
                'exam_category' => [
                    'name' => $exam->examCategory->name,
                ],
                'semester' => [
                    'name' => $passedExam->semester->name,
                ],
                'student_percentage' => round($passedExam->student_percentage, 0),
                'status' => $isPassed ? 'passed' : 'failed',
                'completed_at' => $passedExam->end_at?->format('Y-m-d H:i:s'),
            ];
        });
    }

    /**
     * Get completed offline exams for student.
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
            $totalMarks = $exam->total_marks ?? 100;
            $percentage = $totalMarks > 0 ? ($answer->student_awarded_mark / $totalMarks) * 100 : 0;
            $isPassed = $percentage >= ($exam->min_percentage ?? 50);

            return [
                'id' => $answer->id,
                'exam_id' => $exam->id,
                'exam_name' => $exam->name,
                'exam_type' => 'offline',
                'course' => [
                    'name' => $exam->course->name,
                ],
                'education_level' => [
                    'name' => $exam->educationLevel->name,
                ],
                'exam_category' => [
                    'name' => $exam->examCategory->name,
                ],
                'semester' => [
                    'name' => 'N/A',
                ],
                'student_percentage' => round($percentage, 0),
                'status' => $isPassed ? 'passed' : 'failed',
                'completed_at' => $answer->created_at?->format('Y-m-d H:i:s'),
            ];
        });
    }

    /**
     * Check if student can view their answers.
     */
    private function canViewAnswers(object $exam, object $passedExam): bool
    {
        return $exam->show_student_answers_after_finish && $passedExam->is_finished;
    }

    /**
     * Check if student can view correct answers.
     */
    private function canViewCorrectAnswers(object $exam, object $passedExam): bool
    {
        return ($exam->show_correct_answers_after_finish || $exam->show_correct_answers_directly)
            && $passedExam->is_finished;
    }
}
