<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\EducationCategory;
use App\Models\Tenant\Education\EducationLevel;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * @LRDpriority 1
 * @LRDgroup Course APIs
 */
class CourseController extends Controller
{
    /**
     * Retrieve all courses with pagination
     *
     * @LRDpriority 1
     * @LRDdescription Gets a paginated list of all courses with filtering options
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $query = Course::query()->with(['educationLevel', 'department']);

        // Apply filters manually
        if ($request->has('filter')) {
            $filters = $request->filter;

            if (isset($filters['educational_level_id'])) {
                $query->where('educational_level_id', $filters['educational_level_id']);
            }

            if (isset($filters['educational_department_id'])) {
                $query->where('educational_department_id', $filters['educational_department_id']);
            }

            if (isset($filters['name'])) {
                $query->where('name', 'ILIKE', "%{$filters['name']}%");
            }

            if (isset($filters['code'])) {
                $query->where('code', 'ILIKE', "%{$filters['code']}%");
            }
        }

        $courses = $query->paginate($request->input('per_page', 15))
            ->appends($request->query());

        // Load media for each course
        $courses->getCollection()->each(function ($course) {
            $course->append('image');
        });

        return response()->json([
            'success' => true,
            'data' => $courses,
        ]);
    }

    /**
     * Retrieve top featured courses (most recent courses)
     *
     * @LRDpriority 2
     * @LRDdescription Gets the most recent courses as featured courses
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function featured(Request $request): JsonResponse
    {
        $limit = $request->input('limit', 8);

        $courses = Course::with(['educationLevel', 'department'])
            ->latest()
            ->take($limit)
            ->get();

        // Load media for each course
        $courses->each(function ($course) {
            $course->append('image');
        });

        return response()->json([
            'success' => true,
            'data' => $courses,
        ]);
    }

    /**
     * Retrieve all education levels
     *
     * @LRDpriority 3
     * @LRDdescription Gets all education levels with their categories
     *
     * @return JsonResponse
     */
    public function educationLevels(): JsonResponse
    {
        $educationLevels = EducationLevel::with('category')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $educationLevels,
        ]);
    }

    /**
     * Retrieve all education categories
     *
     * @LRDpriority 4
     * @LRDdescription Gets all education categories with their levels
     *
     * @return JsonResponse
     */
    public function educationCategories(): JsonResponse
    {
        $educationCategories = EducationCategory::with('levels')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $educationCategories,
        ]);
    }

    /**
     * Search for courses
     *
     * @LRDpriority 5
     * @LRDdescription Search for courses by name or code
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function search(Request $request): JsonResponse
    {
        $query = $request->input('query', '');

        // Ensure Arabic characters are handled correctly
        $query = trim($query);

        $courses = Course::query()
            ->where(function ($queryBuilder) use ($query) {
                $queryBuilder->where('name', 'ILIKE', "%{$query}%")
                    ->orWhere('code', 'ILIKE', "%{$query}%");
            })
            ->with(['educationLevel', 'department'])
            ->paginate($request->input('per_page', 15))
            ->appends($request->query());

        // Load media for each course
        $courses->getCollection()->each(function ($course) {
            $course->append('image');
        });

        return response()->json([
            'success' => true,
            'data' => $courses,
        ]);
    }

    /**
     * Retrieve courses filtered by education level
     *
     * @LRDpriority 6
     * @LRDdescription Get courses filtered by education level ID
     *
     * @param Request $request
     * @param string|int $levelId
     * @return JsonResponse
     */
    public function byEducationLevel(Request $request, $levelId): JsonResponse
    {
        $courses = Course::where('educational_level_id', $levelId)
            ->with(['educationLevel', 'department'])
            ->paginate($request->input('per_page', 15))
            ->appends($request->query());

        // Load media for each course
        $courses->getCollection()->each(function ($course) {
            $course->append('image');
        });

        return response()->json([
            'success' => true,
            'data' => $courses,
        ]);
    }

    /**
     * Retrieve details about a specific course
     *
     * @LRDpriority 7
     * @LRDdescription Get detailed information about a specific course
     *
     * @param string|int $id
     * @return JsonResponse
     */
    public function show($id): JsonResponse
    {
        $course = Course::with([
            'educationLevel',
            'department',
            'materials' => function($query) {
                $query->latest()->take(10);
            }
        ])->findOrFail($id);

        // Load media
        $course->append('image');

        return response()->json([
            'success' => true,
            'data' => $course,
        ]);
    }

    /**
     * Retrieve all courses without pagination or filters
     *
     * @LRDpriority 8
     * @LRDdescription Get all courses without pagination
     *
     * @return JsonResponse
     */
    public function all(): JsonResponse
    {
        $courses = Course::with(['educationLevel', 'department'])
            ->get();

        // Load media for each course
        $courses->each(function ($course) {
            $course->append('image');
        });

        return response()->json([
            'success' => true,
            'data' => $courses,
        ]);
    }
}
