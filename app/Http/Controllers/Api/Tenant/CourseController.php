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
            // Don't need to load relationships for the resource
            // ->with(['educationLevel', 'department'])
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
        $courses = Course::query() // Don't load unnecessary relationships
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
            $courses = Course::query() // Don't load unnecessary relationships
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
        
        // Perform the search with case-insensitive matching
        $courses = Course::query()
            ->where(function ($queryBuilder) use ($query) {
                $queryBuilder->where(DB::raw('LOWER(name)'), 'LIKE', '%' . strtolower($query) . '%')
                    ->orWhere(DB::raw('LOWER(code)'), 'LIKE', '%' . strtolower($query) . '%');
            })
            // Don't load unnecessary relationships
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
            // Don't load unnecessary relationships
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
     * @param mixed $id
     * @return JsonResponse
     */
    public function show($id): JsonResponse
    {
        // First check if this is a search request in disguise
        if (!is_numeric($id) || strpos($id, 'search') !== false) {
            return $this->search(request());
        }
        
        $course = Course::find($id);
        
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
        $courses = Course::query() // Don't load unnecessary relationships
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
     * Filter courses by multiple criteria
     *
     * @LRDpriority 9
     * @LRDdescription Get courses filtered by education level, category, or other criteria
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function filter(Request $request): JsonResponse
    {
        // Use Spatie Query Builder for advanced filtering
        $courses = QueryBuilder::for(Course::class)
            ->allowedFilters([
                // Exact filters
                AllowedFilter::exact('id'),
                AllowedFilter::exact('educational_level_id'),
                AllowedFilter::exact('educational_department_id'),
                AllowedFilter::exact('educational_category_id'),
                
                // Partial match filters
                'name',
                'code',
                'description',
                
                // Relationship filters
                AllowedFilter::callback('level_name', function ($query, $value) {
                    $query->whereHas('educationLevel', function ($q) use ($value) {
                        $q->where('name', 'LIKE', "%{$value}%");
                    });
                }),
                AllowedFilter::callback('category_name', function ($query, $value) {
                    $query->whereHas('educationLevel.category', function ($q) use ($value) {
                        $q->where('name', 'LIKE', "%{$value}%");
                    });
                }),
                AllowedFilter::callback('department_name', function ($query, $value) {
                    $query->whereHas('department', function ($q) use ($value) {
                        $q->where('name', 'LIKE', "%{$value}%");
                    });
                }),
            ])
            // Allow sorting
            ->allowedSorts(['name', 'created_at'])
            // Default sort
            ->defaultSort('-created_at')
            // Don't load relationships that aren't needed
            // ->with(['educationLevel.category', 'department'])
            // Paginate and append query string to pagination links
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
}
