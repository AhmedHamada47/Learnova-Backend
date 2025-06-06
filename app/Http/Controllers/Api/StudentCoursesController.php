<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Tenant\Education\StudentCourseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class StudentCoursesController extends Controller
{
    protected StudentCourseService $studentCourseService;

    public function __construct(StudentCourseService $studentCourseService)
    {
        $this->studentCourseService = $studentCourseService;
    }

    /**
     * Get all available courses with pagination
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            // Get pagination parameters
            $perPage = $request->query('per_page', 10);
            $page = $request->query('page', 1);

            // Get filters
            $filters = [
                'search' => $request->query('search'),
                'level_id' => $request->query('level_id'),
                'department_id' => $request->query('department_id'),
            ];

            // Get courses using service
            $courses = $this->studentCourseService->getAllCourses($filters, $perPage, $page);

            // Transform data
            $transformedCourses = $this->studentCourseService->transformCoursesData($courses);

            return response()->json([
                'success' => true,
                'data' => [
                    'courses' => $transformedCourses,
                    'pagination' => [
                        'total' => $courses->total(),
                        'per_page' => $courses->perPage(),
                        'current_page' => $courses->currentPage(),
                        'last_page' => $courses->lastPage(),
                        'from' => $courses->firstItem(),
                        'to' => $courses->lastItem(),
                    ],
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Register student for new courses
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function registerCourses(Request $request): JsonResponse
    {
        try {
            // Validate request
            $validated = $request->validate([
                'course_ids' => 'required|array',
                'course_ids.*' => 'required|exists:courses,id',
                'semester_id' => 'nullable|exists:education_semesters,id',
            ]);

            // Get authenticated student
            $student = $request->user();
            if (!$student) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            // Register courses using service
            $enrollments = $this->studentCourseService->registerStudentForCourses(
                $student,
                $validated['course_ids'],
                $validated['semester_id'] ?? null
            );

            // Get course names for response
            $registeredCourseNames = \App\Models\Tenant\Education\Course::whereIn('id', $validated['course_ids'])
                ->pluck('name')
                ->implode(', ');

            return response()->json([
                'success' => true,
                'message' => 'Successfully registered for the following courses: ' . $registeredCourseNames,
                'data' => [
                    'enrollments' => $enrollments,
                    'course_count' => count($enrollments),
                ],
            ], 201);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Get courses that student has registered for
     * get all registered courses with pagination new and old
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getRegisteredCourses(Request $request): JsonResponse
    {
        try {
            $student = $request->user();
            if (!$student) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            $perPage = $request->query('per_page', 15);

            // Get registered courses using service
            $registrations = $this->studentCourseService->getStudentRegisteredCourses($student, $perPage);

            return response()->json([
                'success' => true,
                'message' => 'Registered courses retrieved successfully',
                'data' => $registrations->items(),
                'pagination' => [
                    'current_page' => $registrations->currentPage(),
                    'per_page' => $registrations->perPage(),
                    'total' => $registrations->total(),
                    'last_page' => $registrations->lastPage(),
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get available courses that student can register for
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getAvailableCourses(Request $request): JsonResponse
    {
        try {
            $student = $request->user();
            if (!$student) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            $perPage = $request->query('per_page', 15);
            $page = $request->query('page', 1);

            // Get filters
            $filters = [
                'search' => $request->query('search'),
            ];

            // Get available courses using service
            $result = $this->studentCourseService->getAvailableCoursesForStudent(
                $student,
                $filters,
                $perPage,
                $page
            );

            return response()->json([
                'success' => true,
                'message' => 'Available courses retrieved successfully',
                'data' => $result['courses'],
                'pagination' => $result['pagination'],
                'semester' => $result['semester']
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
