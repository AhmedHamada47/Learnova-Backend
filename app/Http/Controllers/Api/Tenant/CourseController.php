<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\EducationCategory;
use App\Models\Tenant\Education\EducationLevel;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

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
        $courses = QueryBuilder::for(Course::class)
            ->allowedFilters([
                AllowedFilter::exact('educational_level_id'),
                AllowedFilter::exact('educational_department_id'),
                'name',
                'code',
            ])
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
        // Check all possible query parameter names and extract the search term
        $query = '';
        if ($request->has('query')) {
            $query = $request->input('query');
        } elseif ($request->has('q')) {
            $query = $request->input('q');
        } elseif ($request->has('search')) {
            $query = $request->input('search');
        } elseif ($request->has('searchquery')) {
            $query = $request->input('searchquery');
        } elseif ($request->has('term')) {
            $query = $request->input('term');
        } else {
            // Get all query parameters as a string if specific parameters don't exist
            $allParams = $request->query();
            if (!empty($allParams)) {
                // Just use the first parameter value as the search term
                $query = reset($allParams);
            }
        }
        
        // Ensure Arabic characters are handled correctly
        $query = trim($query);
        
        // If query is empty, return all courses with pagination
        if (empty($query)) {
            $courses = Course::with(['educationLevel', 'department'])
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
        
        // Perform the search with case-insensitive matching
        $courses = Course::query()
            ->where(function ($queryBuilder) use ($query) {
                $queryBuilder->where(DB::raw('LOWER(name)'), 'LIKE', '%' . strtolower($query) . '%')
                    ->orWhere(DB::raw('LOWER(code)'), 'LIKE', '%' . strtolower($query) . '%');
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
     * @param mixed $id
     * @return JsonResponse
     */
    public function show($id): JsonResponse
    {
        // First check if this is a search request in disguise
        if (!is_numeric($id) || strpos($id, 'search') !== false) {
            return $this->search(request());
        }
        
        $course = Course::with([
            'educationLevel',
            'department',
            'materials' => function($query) {
                $query->latest()->take(10);
            }
        ])->find($id);
        
        if (!$course) {
            return response()->json([
                'success' => false,
                'message' => 'Course not found',
                'data' => null,
            ], 404);
        }
        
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
