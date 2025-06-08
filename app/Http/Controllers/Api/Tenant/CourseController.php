<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Resources\CourseResource;
use App\Http\Resources\EducationLevelResource;
use App\Http\Resources\EducationCategoryResource;
use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\EducationCategory;
use App\Models\Tenant\Education\EducationLevel;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\AllowedSort;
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
        $query = Course::query();

        // Manual filtering
        if ($request->has('educational_level_id') && $request->educational_level_id) {
            $query->where('educational_level_id', $request->educational_level_id);
        }
        
        if ($request->has('educational_department_id') && $request->educational_department_id) {
            $query->where('educational_department_id', $request->educational_department_id);
        }
        
        if ($request->has('name') && $request->name) {
            $query->where('name', 'LIKE', '%' . $request->name . '%');
        }
        
        if ($request->has('code') && $request->code) {
            $query->where('code', 'LIKE', '%' . $request->code . '%');
        }

        $courses = $query->paginate($request->input('per_page', 15))
            ->appends($request->query());

        // Load media for each course
        $courses->getCollection()->each(function ($course) {
            $course->append('image');
        });

        // Transform using CourseResource
        $resourceCollection = CourseResource::collection($courses->getCollection());

        return response()->json([
            'success' => true,
            'data' => [
                'current_page' => $courses->currentPage(),
                'data' => $resourceCollection,
                'first_page_url' => $courses->url(1),
                'from' => $courses->firstItem(),
                'last_page' => $courses->lastPage(),
                'last_page_url' => $courses->url($courses->lastPage()),
                'next_page_url' => $courses->nextPageUrl(),
                'path' => $courses->path(),
                'per_page' => $courses->perPage(),
                'prev_page_url' => $courses->previousPageUrl(),
                'to' => $courses->lastItem(),
                'total' => $courses->total(),
            ],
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
        $courses = Course::query()
            ->latest()
            ->paginate($request->input('per_page', 8))
            ->appends($request->query());

        // Load media for each course
        $courses->getCollection()->each(function ($course) {
            $course->append('image');
        });

        // Transform using CourseResource
        $resourceCollection = CourseResource::collection($courses->getCollection());

        return response()->json([
            'success' => true,
            'data' => [
                'current_page' => $courses->currentPage(),
                'data' => $resourceCollection,
                'first_page_url' => $courses->url(1),
                'from' => $courses->firstItem(),
                'last_page' => $courses->lastPage(),
                'last_page_url' => $courses->url($courses->lastPage()),
                'next_page_url' => $courses->nextPageUrl(),
                'path' => $courses->path(),
                'per_page' => $courses->perPage(),
                'prev_page_url' => $courses->previousPageUrl(),
                'to' => $courses->lastItem(),
                'total' => $courses->total(),
            ],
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
    public function educationLevels(Request $request): JsonResponse
    {
        $educationLevels = EducationLevel::with('category')
            ->paginate($request->input('per_page', 15))
            ->appends($request->query());

        // Transform using resource
        $resourceCollection = EducationLevelResource::collection($educationLevels);

        return response()->json([
            'success' => true,
            'data' => [
                'current_page' => $educationLevels->currentPage(),
                'data' => $resourceCollection,
                'first_page_url' => $educationLevels->url(1),
                'from' => $educationLevels->firstItem(),
                'last_page' => $educationLevels->lastPage(),
                'last_page_url' => $educationLevels->url($educationLevels->lastPage()),
                'next_page_url' => $educationLevels->nextPageUrl(),
                'path' => $educationLevels->path(),
                'per_page' => $educationLevels->perPage(),
                'prev_page_url' => $educationLevels->previousPageUrl(),
                'to' => $educationLevels->lastItem(),
                'total' => $educationLevels->total(),
            ],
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
    public function educationCategories(Request $request): JsonResponse
    {
        $educationCategories = EducationCategory::with('levels')
            ->paginate($request->input('per_page', 15))
            ->appends($request->query());

        // Transform using resource
        $resourceCollection = EducationCategoryResource::collection($educationCategories);

        return response()->json([
            'success' => true,
            'data' => [
                'current_page' => $educationCategories->currentPage(),
                'data' => $resourceCollection,
                'first_page_url' => $educationCategories->url(1),
                'from' => $educationCategories->firstItem(),
                'last_page' => $educationCategories->lastPage(),
                'last_page_url' => $educationCategories->url($educationCategories->lastPage()),
                'next_page_url' => $educationCategories->nextPageUrl(),
                'path' => $educationCategories->path(),
                'per_page' => $educationCategories->perPage(),
                'prev_page_url' => $educationCategories->previousPageUrl(),
                'to' => $educationCategories->lastItem(),
                'total' => $educationCategories->total(),
            ],
        ]);
    }

    /**
     * Search for courses
     *
     * @LRDpriority 5
     * @LRDdescription Search for courses by name or code
     *
     * @param Request $request
     * @param string|null $searchTerm Optional route parameter for search term
     * @return JsonResponse
     */
    public function search(Request $request, $searchTerm = null): JsonResponse
    {
        // Priority 1: Use route parameter if provided
        $query = $searchTerm;
        
        // Priority 2: Check query parameters if no route parameter
        if (empty($query)) {
            $query = $request->input('query') 
                ?? $request->input('q') 
                ?? $request->input('search') 
                ?? $request->input('searchquery') 
                ?? $request->input('term')
                ?? '';
        }
        
        // Clean and decode the search term
        $query = trim(urldecode($query));

        // If no search term provided, return empty results with message
        if (empty($query)) {
            return response()->json([
                'success' => true,
                'message' => 'Please provide a search term',
                'data' => [
                    'current_page' => 1,
                    'data' => [],
                    'first_page_url' => null,
                    'from' => null,
                    'last_page' => 1,
                    'last_page_url' => null,
                    'next_page_url' => null,
                    'path' => $request->url(),
                    'per_page' => 15,
                    'prev_page_url' => null,
                    'to' => null,
                    'total' => 0,
                ],
                'search_term' => '',
                'search_info' => 'Use: /api/courses/search/[term] or /api/courses/search?q=[term]'
            ]);
        }

        // Perform the search with case-insensitive matching
        // Only search in columns that exist (name and code)
        $courses = Course::query()
            ->where(function ($queryBuilder) use ($query) {
                $queryBuilder->where(DB::raw('LOWER(name)'), 'LIKE', '%' . strtolower($query) . '%')
                    ->orWhere(DB::raw('LOWER(code)'), 'LIKE', '%' . strtolower($query) . '%');
            })
            ->orderBy('name')
            ->paginate($request->input('per_page', 15))
            ->appends($request->query());

        // Load media for each course
        $courses->getCollection()->each(function ($course) {
            $course->append('image');
        });

        // Transform using CourseResource
        $resourceCollection = CourseResource::collection($courses->getCollection());

        return response()->json([
            'success' => true,
            'data' => [
                'current_page' => $courses->currentPage(),
                'data' => $resourceCollection,
                'first_page_url' => $courses->url(1),
                'from' => $courses->firstItem(),
                'last_page' => $courses->lastPage(),
                'last_page_url' => $courses->url($courses->lastPage()),
                'next_page_url' => $courses->nextPageUrl(),
                'path' => $courses->path(),
                'per_page' => $courses->perPage(),
                'prev_page_url' => $courses->previousPageUrl(),
                'to' => $courses->lastItem(),
                'total' => $courses->total(),
            ],
            'search_term' => $query,
            'results_count' => $courses->total(),
            'search_info' => [
                'searched_in' => ['name', 'code'],
                'case_sensitive' => false,
                'partial_match' => true
            ]
        ]);
    }

    /**
     * Retrieve courses filtered by education level
     *
     * @LRDpriority 6
     * @LRDdescription Get courses filtered by education level ID
     *
     * @param Request $request
     * @param mixed $levelId
     * @return JsonResponse
     */
    public function byEducationLevel(Request $request, $levelId): JsonResponse
    {
        $courses = Course::where('educational_level_id', $levelId)
            ->paginate($request->input('per_page', 15))
            ->appends($request->query());

        // Load media for each course
        $courses->getCollection()->each(function ($course) {
            $course->append('image');
        });

        // Transform using CourseResource
        $resourceCollection = CourseResource::collection($courses->getCollection());

        return response()->json([
            'success' => true,
            'data' => [
                'current_page' => $courses->currentPage(),
                'data' => $resourceCollection,
                'first_page_url' => $courses->url(1),
                'from' => $courses->firstItem(),
                'last_page' => $courses->lastPage(),
                'last_page_url' => $courses->url($courses->lastPage()),
                'next_page_url' => $courses->nextPageUrl(),
                'path' => $courses->path(),
                'per_page' => $courses->perPage(),
                'prev_page_url' => $courses->previousPageUrl(),
                'to' => $courses->lastItem(),
                'total' => $courses->total(),
            ],
        ]);
    }

    /**
     * Retrieve details about a specific course
     *
     * @LRDpriority 7
     * @LRDdescription Get detailed information about a specific course
     *
     * @param mixed $id Route parameter (string) that will be validated and converted to int
     * @return JsonResponse
     */
    public function show($id): JsonResponse
    {
        // Enhanced validation for the show method
        // Laravel routes pass parameters as strings, so we accept mixed and validate
        
        // Check if this is obviously not a numeric ID
        if (!is_numeric($id)) {
            // Check if it contains search-related patterns
            if (
                strpos((string)$id, 'search') !== false || 
                strpos((string)$id, 'query') !== false || 
                strpos((string)$id, '=') !== false ||
                preg_match('/[^\d]/', (string)$id) // Contains non-digit characters
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid course ID format. Course ID must be a numeric value.',
                    'data' => null,
                    'debug_info' => [
                        'received_id' => $id,
                        'received_type' => gettype($id),
                        'suggestion' => 'Use /api/courses/search for searching courses'
                    ]
                ], 400);
            }
        }

        // Convert to integer for safe database query
        $courseId = (int) $id;
        
        // Additional validation: ensure the converted ID is positive
        if ($courseId <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Course ID must be a positive integer.',
                'data' => null,
                'debug_info' => [
                    'received_id' => $id,
                    'converted_id' => $courseId
                ]
            ], 400);
        }

        $course = Course::find($courseId);

        if (!$course) {
            return response()->json([
                'success' => false,
                'message' => 'Course not found',
                'data' => null,
            ], 404);
        }

        // Load media
        $course->append('image');

        // Transform using CourseResource
        $resourceItem = new CourseResource($course);

        return response()->json([
            'success' => true,
            'data' => $resourceItem,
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
    public function all(Request $request): JsonResponse
    {
        $courses = Course::query()
            ->paginate($request->input('per_page', 15))
            ->appends($request->query());

        // Load media for each course
        $courses->getCollection()->each(function ($course) {
            $course->append('image');
        });

        // Transform using CourseResource
        $resourceCollection = CourseResource::collection($courses->getCollection());

        return response()->json([
            'success' => true,
            'data' => [
                'current_page' => $courses->currentPage(),
                'data' => $resourceCollection,
                'first_page_url' => $courses->url(1),
                'from' => $courses->firstItem(),
                'last_page' => $courses->lastPage(),
                'last_page_url' => $courses->url($courses->lastPage()),
                'next_page_url' => $courses->nextPageUrl(),
                'path' => $courses->path(),
                'per_page' => $courses->perPage(),
                'prev_page_url' => $courses->previousPageUrl(),
                'to' => $courses->lastItem(),
                'total' => $courses->total(),
            ],
        ]);
    }

    /**
     * Filter courses by multiple criteria using Spatie QueryBuilder
     *
     * @LRDpriority 9
     * @LRDdescription Get courses filtered by education level, category, or other criteria using advanced QueryBuilder
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function filter(Request $request): JsonResponse
    {
        $courses = QueryBuilder::for(Course::class)
            ->allowedFilters([
                // Exact filters for IDs (only existing columns)
                AllowedFilter::exact('id'),
                AllowedFilter::exact('educational_level_id'),
                AllowedFilter::exact('educational_department_id'),
                
                // Alternative parameter names for flexibility
                AllowedFilter::exact('level_id', 'educational_level_id'),
                AllowedFilter::exact('category_id', 'educational_department_id'),
                AllowedFilter::exact('department_id', 'educational_department_id'),

                // Partial match filters for text fields
                AllowedFilter::partial('name'),
                AllowedFilter::partial('code'),

                // Date range filters
                AllowedFilter::scope('created_after'),
                AllowedFilter::scope('created_before'),
            ])
            ->allowedSorts([
                'id',
                'name',
                'code',
                'created_at',
                'updated_at',
                AllowedSort::field('latest', 'created_at'),
                AllowedSort::field('oldest', 'created_at'),
                AllowedSort::field('alphabetical', 'name'),
            ])
            ->allowedIncludes([
                // Only include relationships that exist
                // 'educationLevel',
                // 'department',
                // 'educationLevel.category'
            ])
            ->defaultSort('-created_at')
            ->paginate($request->input('per_page', 15))
            ->appends($request->query());

        // Load media for each course
        $courses->getCollection()->each(function ($course) {
            $course->append('image');
        });

        // Transform using CourseResource
        $resourceCollection = CourseResource::collection($courses->getCollection());

        // Get applied filters for debugging (simplified)
        $appliedFilters = [];
        
        // Check for Spatie format filters
        foreach ($request->query() as $key => $value) {
            if (str_starts_with($key, 'filter') && is_array($value)) {
                foreach ($value as $filterKey => $filterValue) {
                    if (!empty($filterValue)) {
                        $appliedFilters[$filterKey] = $filterValue;
                    }
                }
            }
        }
        
        // Check for legacy format filters  
        $legacyFilters = [
            'educational_level_id', 'educational_department_id',
            'level_id', 'category_id', 'department_id', 'name', 'code'
        ];
        
        foreach ($legacyFilters as $filter) {
            if ($request->has($filter) && !empty($request->input($filter))) {
                $appliedFilters[$filter] = $request->input($filter);
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'current_page' => $courses->currentPage(),
                'data' => $resourceCollection,
                'first_page_url' => $courses->url(1),
                'from' => $courses->firstItem(),
                'last_page' => $courses->lastPage(),
                'last_page_url' => $courses->url($courses->lastPage()),
                'next_page_url' => $courses->nextPageUrl(),
                'path' => $courses->path(),
                'per_page' => $courses->perPage(),
                'prev_page_url' => $courses->previousPageUrl(),
                'to' => $courses->lastItem(),
                'total' => $courses->total(),
            ],
            'filters_applied' => $appliedFilters,
        ]);
    }
}
