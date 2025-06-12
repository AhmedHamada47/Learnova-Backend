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

            // Transform the data - returning exam card data for frontend display
            $transformedExams = $exams->getCollection()->map(function ($exam) {
                return [
                    'id' => $exam->id,
                    'name' => $exam->name, // العنوان
                    'description' => $exam->description,
                    'question_number' => $exam->question_number, // عدد الأسئلة
                    'duration_in_seconds' => $exam->duration_in_seconds,
                    'duration_formatted' => $this->formatDuration($exam->duration_in_seconds), // المدة
                    'allowed_chances' => $exam->allowed_chances,
                    'min_percentage' => $exam->min_percentage,
                    'start_at' => $exam->start_at?->format('Y/m/d'), // التاريخ
                    'start_time' => $exam->start_at?->format('H:i A'), // الوقت
                    'end_at' => $exam->end_at?->format('Y/m/d'),
                    'end_time' => $exam->end_at?->format('H:i A'),
                    'is_published' => $exam->is_published,
                    'course' => [
                        'id' => $exam->course->id,
                        'name' => $exam->course->name, // اسم المقرر
                        'code' => $exam->course->code,
                    ],
                    'education_level' => [
                        'id' => $exam->educationLevel->id,
                        'name' => $exam->educationLevel->name,
                    ],
                    'exam_category' => [
                        'id' => $exam->examCategory->id,
                        'name' => $exam->examCategory->name, // نوع الامتحان
                    ],
                    // حالة الامتحان والتحكم
                    'status' => $this->calculateExamStatus($exam), // متاح/نشط/منتهي
                    'availability_status' => $this->getAvailabilityStatus($exam), // متاح/غير متاح
                    'time_remaining' => $this->calculateTimeRemaining($exam),
                    'action_button' => $this->getActionButton($exam), // نص الزر
                    'can_take_exam' => $this->canTakeExam($exam), // هل يمكن دخول الامتحان
                    'created_at' => $exam->created_at?->format('Y-m-d H:i:s'),
                    'updated_at' => $exam->updated_at?->format('Y-m-d H:i:s'),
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
                        'id' => $firstExam->course->id,
                        'name' => $firstExam->course->name,
                        'code' => $firstExam->course->code,
                    ],
                    'exams_count' => $courseExams->count(),
                    'exams' => $courseExams->map(function ($exam) {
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
                            'is_published' => $exam->is_published,
                            'show_student_answers_after_finish' => $exam->show_student_answers_after_finish,
                            'show_correct_answers_after_finish' => $exam->show_correct_answers_after_finish,
                            'show_correct_answers_directly' => $exam->show_correct_answers_directly,
                            'created_at' => $exam->created_at?->format('Y-m-d H:i:s'),
                            'updated_at' => $exam->updated_at?->format('Y-m-d H:i:s'),
                            'education_level' => [
                                'id' => $exam->educationLevel->id,
                                'name' => $exam->educationLevel->name,
                            ],
                            'exam_category' => [
                                'id' => $exam->examCategory->id,
                                'name' => $exam->examCategory->name,
                            ],
                            'status' => $this->calculateExamStatus($exam),
                            'time_remaining' => $this->calculateTimeRemaining($exam),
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
                        'completed_exams' => 0,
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

            // Get completed exams count - ALL completed exams, not just for currently registered courses
            $completedOnlineExams = \App\Models\Tenant\Examination\OnlinePassedExam::where('user_id', $student->id)
                ->where('is_finished', true)
                ->count();

            $completedOfflineExams = \App\Models\Tenant\Examination\OfflineExamStudentAnswer::where('user_id', $student->id)
                ->count();

            $totalCompletedExams = $completedOnlineExams + $completedOfflineExams;

            // Calculate average results and highest score
            $averageScore = 0;
            $highestScore = 0;

            if ($completedOnlineExams > 0) {
                // Get average score from completed online exams
                $onlineScores = \App\Models\Tenant\Examination\OnlinePassedExam::where('user_id', $student->id)
                    ->where('is_finished', true)
                    ->pluck('student_percentage');
                
                $averageScore = $onlineScores->avg() ?? 0;
                $highestScore = $onlineScores->max() ?? 0;
            }
            
            // Also check offline exams for highest score if any
            if ($completedOfflineExams > 0) {
                $offlineScores = \App\Models\Tenant\Examination\OfflineExamStudentAnswer::where('user_id', $student->id)
                    ->join('offline_exam_models', 'offline_exam_student_answers.offline_exam_model_id', '=', 'offline_exam_models.id')
                    ->join('offline_exams', 'offline_exam_models.offline_exam_id', '=', 'offline_exams.id')
                    ->selectRaw('(offline_exam_student_answers.student_awarded_mark / offline_exams.total_marks) * 100 as percentage')
                    ->pluck('percentage');
                
                if ($completedOnlineExams > 0) {
                    // Combine online and offline scores for average
                    $allScores = $onlineScores->merge($offlineScores);
                    $averageScore = $allScores->avg() ?? 0;
                    $highestScore = max($highestScore, $offlineScores->max() ?? 0);
                } else {
                    // Only offline scores
                    $averageScore = $offlineScores->avg() ?? 0;
                    $highestScore = $offlineScores->max() ?? 0;
                }
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'total_available_exams' => $totalExams,
                    'upcoming_exams' => $upcomingExams,
                    'active_exams' => $activeExams,
                    'ended_exams' => $endedExams,
                    'completed_exams' => $totalCompletedExams,
                    'registered_courses' => count($registeredCourseIds),
                    'total_exams' => $totalExams + $totalCompletedExams, // مجموع المتاحة + المكتملة
                    'average_results' => round($averageScore, 0), // متوسط النتائج
                    'highest_score' => round($highestScore, 0), // أعلى نتيجة
                    'breakdown' => [
                        'completed_online_exams' => $completedOnlineExams,
                        'completed_offline_exams' => $completedOfflineExams,
                    ],
                    'summary' => [
                        'available_breakdown' => [
                            'upcoming' => $upcomingExams,
                            'active' => $activeExams,
                            'ended' => $endedExams,
                        ],
                        'completed_breakdown' => [
                            'online' => $completedOnlineExams,
                            'offline' => $completedOfflineExams,
                        ],
                        'performance' => [
                            'average_score' => round($averageScore, 1),
                            'highest_score' => round($highestScore, 1),
                            'total_attempts' => $totalCompletedExams,
                        ],
                        'grand_total' => $totalExams + $totalCompletedExams,
                    ]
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

            // Prepare response data - returning ALL exam result data
            $data = [
                'attempt_id' => $passedExam->id,
                'exam_id' => $exam->id,
                'exam_name' => $exam->name,
                'exam_description' => $exam->description,
                'question_number' => $exam->question_number,
                'duration_in_seconds' => $exam->duration_in_seconds,
                'duration_formatted' => $this->formatDuration($exam->duration_in_seconds),
                'allowed_chances' => $exam->allowed_chances,
                'min_percentage' => $exam->min_percentage,
                'start_at' => $exam->start_at?->format('Y-m-d H:i:s'),
                'end_at' => $exam->end_at?->format('Y-m-d H:i:s'),
                'attempt_start_time' => $passedExam->start_at?->format('Y-m-d H:i:s'),
                'attempt_end_time' => $passedExam->end_at?->format('Y-m-d H:i:s'),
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
                'student_percentage' => round($passedExam->student_percentage, 0),
                'status' => $isPassed ? 'passed' : 'failed',
                'is_finished' => $passedExam->is_finished,
                'exam_settings' => [
                    'show_student_answers_after_finish' => $exam->show_student_answers_after_finish,
                    'show_correct_answers_after_finish' => $exam->show_correct_answers_after_finish,
                    'show_correct_answers_directly' => $exam->show_correct_answers_directly,
                ],
                'created_at' => $passedExam->created_at?->format('Y-m-d H:i:s'),
                'updated_at' => $passedExam->updated_at?->format('Y-m-d H:i:s'),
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

            // Transform answers data - returning ALL answer data
            $transformedAnswers = $studentAnswers->map(function ($answer, $index) use ($showCorrectAnswers) {
                $questionData = [
                    'answer_id' => $answer->id,
                    'question_id' => $answer->question->id,
                    'question_number' => $index + 1,
                    'question_name' => $answer->question->name,
                    'question_text' => $answer->question->text,
                    'question_type' => $answer->question->type,
                    'explanation_text' => $answer->question->explanation_text,
                    'student_answer' => $answer->answer,
                    'student_answer_text' => $answer->student_answer_text,
                    'is_correct' => $answer->is_correct,
                    'answer_time' => $answer->created_at?->format('Y-m-d H:i:s'),
                    'choices' => $answer->question->choices ? $answer->question->choices->map(function ($choice) use ($showCorrectAnswers) {
                        $choiceData = [
                            'choice_id' => $choice->id,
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
                    'attempt_id' => $passedExam->id,
                    'exam_id' => $exam->id,
                    'exam_name' => $exam->name,
                    'exam_description' => $exam->description,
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
                    'exam_settings' => [
                        'show_student_answers_after_finish' => $exam->show_student_answers_after_finish,
                        'show_correct_answers_after_finish' => $exam->show_correct_answers_after_finish,
                        'show_correct_answers_directly' => $exam->show_correct_answers_directly,
                    ],
                    'summary' => [
                        'total_questions' => $totalQuestions,
                        'correct_answers' => $correctAnswers,
                        'wrong_answers' => $totalQuestions - $correctAnswers,
                        'accuracy_percentage' => $totalQuestions > 0 ? round(($correctAnswers / $totalQuestions) * 100, 0) : 0,
                        'student_percentage' => round($passedExam->student_percentage, 0),
                        'min_percentage' => $exam->min_percentage,
                        'status' => $passedExam->student_percentage >= $exam->min_percentage ? 'passed' : 'failed',
                    ],
                    'questions_and_answers' => $transformedAnswers,
                    'attempt_details' => [
                        'start_time' => $passedExam->start_at?->format('Y-m-d H:i:s'),
                        'end_time' => $passedExam->end_at?->format('Y-m-d H:i:s'),
                        'duration_taken' => $passedExam->start_at && $passedExam->end_at ? 
                            $this->formatDuration($passedExam->start_at->diffInSeconds($passedExam->end_at)) : 'N/A',
                        'is_finished' => $passedExam->is_finished,
                    ],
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
     * Get comprehensive exam data for authenticated student.
     * Returns all exam-related information including available, completed, statistics.
     *
     * @LRDpriority 0
     * @LRDdescription Gets comprehensive exam data with all available information
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getAllExamData(Request $request): JsonResponse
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

            // Build comprehensive response
            $data = [
                'student_info' => [
                    'id' => $student->id,
                    'name' => $student->name,
                    'email' => $student->email,
                    'registered_courses_count' => count($registeredCourseIds),
                ],
                'statistics' => $this->getExamStatisticsData($student, $registeredCourseIds),
                'available_exams' => $this->getAvailableExamsData($student, $registeredCourseIds),
                'completed_exams' => $this->getCompletedExamsData($student),
                'courses_with_exams' => $this->getCoursesWithExamsData($registeredCourseIds),
            ];

            return response()->json([
                'success' => true,
                'data' => $data,
                'generated_at' => now()->format('Y-m-d H:i:s'),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving comprehensive exam data: ' . $e->getMessage(),
                'data' => null,
            ], 500);
        }
    }

    /**
     * Get exam statistics data for comprehensive response.
     */
    private function getExamStatisticsData(object $student, array $registeredCourseIds): array
    {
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

        // Get completed exams count - ALL completed exams
        $completedOnlineExams = \App\Models\Tenant\Examination\OnlinePassedExam::where('user_id', $student->id)
            ->where('is_finished', true)
            ->count();

        $completedOfflineExams = \App\Models\Tenant\Examination\OfflineExamStudentAnswer::where('user_id', $student->id)
            ->count();

        $totalCompletedExams = $completedOnlineExams + $completedOfflineExams;

        return [
            'total_available_exams' => $totalExams,
            'upcoming_exams' => $upcomingExams,
            'active_exams' => $activeExams,
            'ended_exams' => $endedExams,
            'completed_exams' => $totalCompletedExams,
            'registered_courses' => count($registeredCourseIds),
            'breakdown' => [
                'completed_online_exams' => $completedOnlineExams,
                'completed_offline_exams' => $completedOfflineExams,
            ]
        ];
    }

    /**
     * Get available exams data for comprehensive response.
     */
    private function getAvailableExamsData(object $student, array $registeredCourseIds): array
    {
        if (empty($registeredCourseIds)) {
            return ['exams' => [], 'total_count' => 0];
        }

        $exams = OnlineExam::with([
            'educationLevel:id,name',
            'examCategory:id,name',
            'course:id,name,code'
        ])
            ->where('is_published', true)
            ->whereIn('course_id', $registeredCourseIds)
            ->orderBy('start_at', 'asc')
            ->get();

        $transformedExams = $exams->map(function ($exam) {
            $now = Carbon::now();
            $status = 'upcoming';
            if ($exam->start_at <= $now && $exam->end_at >= $now) {
                $status = 'active';
            } elseif ($exam->end_at < $now) {
                $status = 'ended';
            }

            return [
                'id' => $exam->id,
                'name' => $exam->name,
                'description' => $exam->description,
                'question_number' => $exam->question_number,
                'duration_formatted' => $this->formatDuration($exam->duration_in_seconds),
                'duration_seconds' => $exam->duration_in_seconds,
                'allowed_chances' => $exam->allowed_chances,
                'min_percentage' => $exam->min_percentage,
                'start_at' => $exam->start_at?->format('Y-m-d H:i:s'),
                'end_at' => $exam->end_at?->format('Y-m-d H:i:s'),
                'status' => $status,
                'is_published' => $exam->is_published,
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
            ];
        });

        return [
            'exams' => $transformedExams,
            'total_count' => $exams->count(),
        ];
    }

    /**
     * Get completed exams data for comprehensive response.
     */
    private function getCompletedExamsData(object $student): array
    {
        $completedExams = collect();

        // Get completed online exams
        $onlineExams = $this->getCompletedOnlineExams($student, []);
        $completedExams = $completedExams->merge($onlineExams);

        // Get completed offline exams
        $offlineExams = $this->getCompletedOfflineExams($student, []);
        $completedExams = $completedExams->merge($offlineExams);

        // Sort by completion date (most recent first)
        $completedExams = $completedExams->sortByDesc('completed_at')->values();

        return [
            'exams' => $completedExams,
            'total_count' => $completedExams->count(),
            'summary' => [
                'total_completed' => $completedExams->count(),
                'passed_count' => $completedExams->where('status', 'passed')->count(),
                'failed_count' => $completedExams->where('status', 'failed')->count(),
                'online_count' => $completedExams->where('exam_type', 'online')->count(),
                'offline_count' => $completedExams->where('exam_type', 'offline')->count(),
            ],
        ];
    }

    /**
     * Get courses with exams data for comprehensive response.
     */
    private function getCoursesWithExamsData(array $registeredCourseIds): array
    {
        if (empty($registeredCourseIds)) {
            return ['courses' => [], 'total_count' => 0];
        }

        $courses = \App\Models\Tenant\Education\Course::with([
            'educationLevel:id,name',
            'educationDepartment:id,name',
        ])
            ->whereIn('id', $registeredCourseIds)
            ->withCount([
                'onlineExams as total_exams_count',
                'onlineExams as active_exams_count' => function ($query) {
                    $now = Carbon::now();
                    $query->where('is_published', true)
                        ->where('start_at', '<=', $now)
                        ->where('end_at', '>=', $now);
                },
                'onlineExams as upcoming_exams_count' => function ($query) {
                    $now = Carbon::now();
                    $query->where('is_published', true)
                        ->where('start_at', '>', $now);
                },
                'onlineExams as ended_exams_count' => function ($query) {
                    $now = Carbon::now();
                    $query->where('is_published', true)
                        ->where('end_at', '<', $now);
                },
            ])
            ->get();

        $transformedCourses = $courses->map(function ($course) {
            return [
                'id' => $course->id,
                'name' => $course->name,
                'code' => $course->code,
                'description' => $course->description,
                'education_level' => [
                    'id' => $course->educationLevel->id,
                    'name' => $course->educationLevel->name,
                ],
                'education_department' => [
                    'id' => $course->educationDepartment->id,
                    'name' => $course->educationDepartment->name,
                ],
                'exam_counts' => [
                    'total_exams' => $course->total_exams_count,
                    'active_exams' => $course->active_exams_count,
                    'upcoming_exams' => $course->upcoming_exams_count,
                    'ended_exams' => $course->ended_exams_count,
                ],
            ];
        });

        return [
            'courses' => $transformedCourses,
            'total_count' => $courses->count(),
        ];
    }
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
                'exam_name' => $exam->name, // العنوان
                'exam_type' => 'online',
                'exam_description' => $exam->description,
                'question_number' => $exam->question_number, // عدد الأسئلة
                'duration_in_seconds' => $exam->duration_in_seconds,
                'duration_formatted' => $this->formatDuration($exam->duration_in_seconds), // المدة
                'allowed_chances' => $exam->allowed_chances,
                'min_percentage' => $exam->min_percentage,
                'completed_at' => $passedExam->end_at?->format('Y/m/d'), // تاريخ الانتهاء
                'completed_time' => $passedExam->end_at?->format('H:i A'), // وقت الانتهاء
                'attempt_start_time' => $passedExam->start_at?->format('Y-m-d H:i:s'),
                'attempt_end_time' => $passedExam->end_at?->format('Y-m-d H:i:s'),
                'course' => [
                    'id' => $exam->course->id,
                    'name' => $exam->course->name, // اسم المقرر
                    'code' => $exam->course->code,
                ],
                'education_level' => [
                    'id' => $exam->educationLevel->id,
                    'name' => $exam->educationLevel->name,
                ],
                'exam_category' => [
                    'id' => $exam->examCategory->id,
                    'name' => $exam->examCategory->name, // نوع الامتحان
                ],
                'semester' => [
                    'id' => $passedExam->semester->id,
                    'name' => $passedExam->semester->name,
                ],
                'student_percentage' => round($passedExam->student_percentage, 0), // النتيجة
                'status' => $isPassed ? 'passed' : 'failed', // ناجح/راسب
                'status_text' => $isPassed ? 'مكتمل' : 'مكتمل', // نص الحالة
                'is_finished' => $passedExam->is_finished,
                'action_button' => 'عرض التفاصيل', // نص الزر
                'created_at' => $passedExam->created_at?->format('Y-m-d H:i:s'),
                'updated_at' => $passedExam->updated_at?->format('Y-m-d H:i:s'),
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
                'exam_description' => $exam->description,
                'total_marks' => $exam->total_marks,
                'min_percentage' => $exam->min_percentage,
                'student_awarded_mark' => $answer->student_awarded_mark,
                'instructor_notes' => $answer->instructor_notes,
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
                    'name' => 'N/A',
                ],
                'student_percentage' => round($percentage, 0),
                'status' => $isPassed ? 'passed' : 'failed',
                'completed_at' => $answer->created_at?->format('Y-m-d H:i:s'),
                'created_at' => $answer->created_at?->format('Y-m-d H:i:s'),
                'updated_at' => $answer->updated_at?->format('Y-m-d H:i:s'),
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

    /**
     * Calculate exam status based on current time.
     */
    private function calculateExamStatus(object $exam): string
    {
        $now = Carbon::now();
        
        if ($exam->start_at > $now) {
            return 'upcoming';
        } elseif ($exam->start_at <= $now && $exam->end_at >= $now) {
            return 'active';
        } else {
            return 'ended';
        }
    }

    /**
     * Calculate time remaining for exam.
     */
    private function calculateTimeRemaining(object $exam): ?string
    {
        $now = Carbon::now();
        
        if ($exam->start_at > $now) {
            // Time until exam starts
            $diffInMinutes = $now->diffInMinutes($exam->start_at);
            return "Starts in {$diffInMinutes} minutes";
        } elseif ($exam->start_at <= $now && $exam->end_at >= $now) {
            // Time remaining to finish
            $diffInMinutes = $now->diffInMinutes($exam->end_at);
            return "{$diffInMinutes} minutes remaining";
        } else {
            // Exam has ended
            return 'Exam ended';
        }
    }

    /**
     * Get availability status for frontend display.
     */
    private function getAvailabilityStatus(object $exam): string
    {
        $now = Carbon::now();
        
        if (!$exam->is_published) {
            return 'غير متاح';
        }
        
        if ($exam->start_at > $now) {
            return 'قريباً';
        } elseif ($exam->start_at <= $now && $exam->end_at >= $now) {
            return 'متاح';
        } else {
            return 'منتهي';
        }
    }

    /**
     * Get action button text based on exam status.
     */
    private function getActionButton(object $exam): string
    {
        $now = Carbon::now();
        
        if (!$exam->is_published) {
            return 'غير متاح';
        }
        
        if ($exam->start_at > $now) {
            return 'سيبدأ قريباً';
        } elseif ($exam->start_at <= $now && $exam->end_at >= $now) {
            return 'فتح الامتحان';
        } else {
            return 'عرض النتائج';
        }
    }

    /**
     * Check if student can take the exam.
     */
    private function canTakeExam(object $exam): bool
    {
        $now = Carbon::now();
        
        return $exam->is_published && 
               $exam->start_at <= $now && 
               $exam->end_at >= $now;
    }
}
