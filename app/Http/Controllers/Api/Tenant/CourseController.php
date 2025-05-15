<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\EducationLevel;
use App\Models\Tenant\Education\TeacherCourse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class CourseController extends Controller
{
    /**
     * Get paginated courses with filtering and sorting
     * 
     * @LRDdescription List all courses with pagination, filtering, and sorting options
     * @LRDparam page int The page number for pagination (default: 1)
     * @LRDparam per_page int Number of items per page (default: 6)
     * @LRDparam filter[educational_level_id] int Filter results by education level ID
     * @LRDparam filter[educational_department_id] int Filter results by department ID
     * @LRDparam filter[name] string Filter by course name (partial match)
     * @LRDparam filter[code] string Filter by course code (partial match)
     * @LRDparam sort string Sort field, prefix with - for descending (e.g., -created_at, name)
     * @LRDresponses 200
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        // Define default pagination settings
        $perPage = $request->input('per_page', 6);
        $page = $request->input('page', 1);

        // Build query with QueryBuilder
        $courses = QueryBuilder::for(Course::class)
            ->with(['department', 'educationLevel'])
            ->allowedFilters([
                AllowedFilter::exact('educational_level_id'),
                AllowedFilter::exact('educational_department_id'),
                AllowedFilter::partial('name'),
                AllowedFilter::partial('code'),
            ])
            ->allowedSorts(['name', 'created_at'])
            ->defaultSort('-created_at')
            ->paginate($perPage, ['*'], 'page', $page);

        // Manually get count of total pages
        $totalPages = ceil($courses->total() / $courses->perPage());

        // Transform courses data to include necessary info
        $transformedCourses = $courses->map(function ($course) {
            return [
                'id' => $course->id,
                'name' => $course->name,
                'code' => $course->code,
                'color' => $course->color,
                'image' => $course->image, // Using the accessor method from the model
                'department' => $course->department ? [
                    'id' => $course->department->id,
                    'name' => $course->department->name
                ] : null,
                'level' => $course->educationLevel ? [
                    'id' => $course->educationLevel->id,
                    'name' => $course->educationLevel->name
                ] : null,
                'materials_count' => $course->materials->count(),
                'has_online_exams' => $course->onlineExams->isNotEmpty(),
                'has_offline_exams' => $course->offlineExams->isNotEmpty(),
            ];
        });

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
                    'total_pages' => $totalPages
                ]
            ]
        ]);
    }

    /**
     * Search for courses
     * 
     * @LRDdescription Search for courses by name or code
     * @LRDparam query string required Search term for course name or code
     * @LRDparam page int The page number for pagination (default: 1)
     * @LRDparam per_page int Number of items per page (default: 6)
     * @LRDparam filter[educational_level_id] int Filter results by education level ID
     * @LRDparam filter[educational_department_id] int Filter results by department ID
     * @LRDresponses 200,422
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function search(Request $request): JsonResponse
    {
        // Validate request
        $request->validate([
            'query' => 'required|string|min:1',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:50',
            'filter.educational_level_id' => 'nullable|integer',
            'filter.educational_department_id' => 'nullable|integer',
        ]);
        
        $query = $request->input('query', '');
        
        if (empty($query)) {
            return response()->json([
                'success' => false,
                'message' => 'Search query is required',
                'data' => []
            ], 422);
        }

        // Search in course name and code
        $courses = QueryBuilder::for(Course::class)
            ->with(['department', 'educationLevel'])
            ->where(function ($queryBuilder) use ($query) {
                $queryBuilder->where('name', 'like', "%{$query}%")
                    ->orWhere('code', 'like', "%{$query}%");
            })
            ->allowedFilters([
                AllowedFilter::exact('educational_level_id'),
                AllowedFilter::exact('educational_department_id'),
            ])
            ->defaultSort('-created_at')
            ->paginate(6);

        // Transform courses data
        $transformedCourses = $courses->map(function ($course) {
            return [
                'id' => $course->id,
                'name' => $course->name,
                'code' => $course->code,
                'color' => $course->color,
                'image' => $course->image,
                'department' => $course->department ? [
                    'id' => $course->department->id,
                    'name' => $course->department->name
                ] : null,
                'level' => $course->educationLevel ? [
                    'id' => $course->educationLevel->id,
                    'name' => $course->educationLevel->name
                ] : null,
            ];
        });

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
                ]
            ]
        ]);
    }

    /**
     * Get all courses without any relationships or filtering
     * 
     * @LRDdescription Get a simple list of all courses with basic information only
     * @LRDresponses 200
     *
     * @return JsonResponse
     */
    public function all(): JsonResponse
    {
        // Get all courses with no relationships or filtering
        $courses = Course::select('id', 'name', 'code', 'color', 'educational_level_id', 'educational_department_id')
            ->orderBy('name')
            ->get();

        // Transform courses data to include only basic info
        $transformedCourses = $courses->map(function ($course) {
            return [
                'id' => $course->id,
                'name' => $course->name,
                'code' => $course->code,
                'color' => $course->color,
                'image' => $course->image,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'courses' => $transformedCourses
            ]
        ]);
    }

    /**
     * Get paginated courses (6 per page by default) with minimal data
     * 
     * @LRDdescription Get courses with pagination (6 per page by default)
     * @LRDparam page int The page number for pagination (default: 1)
     * @LRDparam per_page int Number of items per page (default: 6)
     * @LRDresponses 200
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function paginated(Request $request): JsonResponse
    {
        // Define default pagination settings
        $perPage = $request->input('per_page', 6);
        $page = $request->input('page', 1);

        // Get paginated courses
        $courses = Course::select('id', 'name', 'code', 'color', 'educational_level_id', 'educational_department_id')
            ->orderBy('name')
            ->paginate($perPage, ['*'], 'page', $page);

        // Transform courses data
        $transformedCourses = $courses->map(function ($course) {
            return [
                'id' => $course->id,
                'name' => $course->name,
                'code' => $course->code,
                'color' => $course->color,
                'image' => $course->image,
            ];
        });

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
                ]
            ]
        ]);
    }

    /**
     * Filter courses by education level only
     * 
     * @LRDdescription Filter courses by education level ID with pagination
     * @LRDparam level_id int Required education level ID
     * @LRDparam page int The page number for pagination (default: 1)
     * @LRDparam per_page int Number of items per page (default: 6) 
     * @LRDresponses 200,422
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function filterByLevel(Request $request): JsonResponse
    {
        // Validate request
        $validated = $request->validate([
            'level_id' => 'required|integer',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:50',
        ]);
        
        // Define default pagination settings
        $perPage = $request->input('per_page', 6);
        $page = $request->input('page', 1);
        $levelId = $request->input('level_id');
        
        // Get courses filtered by level ID
        $courses = Course::select('id', 'name', 'code', 'color', 'educational_level_id', 'educational_department_id')
            ->where('educational_level_id', $levelId)
            ->orderBy('name')
            ->paginate($perPage, ['*'], 'page', $page);

        // Transform courses data
        $transformedCourses = $courses->map(function ($course) {
            return [
                'id' => $course->id,
                'name' => $course->name,
                'code' => $course->code,
                'color' => $course->color,
                'image' => $course->image,
            ];
        });

        // Get the level name
        $levelName = EducationLevel::where('id', $levelId)->value('name');

        return response()->json([
            'success' => true,
            'data' => [
                'education_level' => [
                    'id' => $levelId,
                    'name' => $levelName ?? 'Unknown Level',
                ],
                'courses' => $transformedCourses,
                'pagination' => [
                    'total' => $courses->total(),
                    'per_page' => $courses->perPage(),
                    'current_page' => $courses->currentPage(),
                    'last_page' => $courses->lastPage(),
                    'from' => $courses->firstItem(),
                    'to' => $courses->lastItem(),
                ]
            ]
        ]);
    }
    
    /**
     * Get featured courses (latest 6 courses)
     * 
     * @LRDdescription Get the latest 6 courses as featured courses
     * @LRDresponses 200
     *
     * @return JsonResponse
     */
    public function featured(): JsonResponse
    {
        // Load featured courses (latest 6)
        $featuredCourses = Course::with(['department', 'educationLevel'])
            ->latest()
            ->take(6)
            ->get();

        // Transform courses data
        $transformedCourses = $featuredCourses->map(function ($course) {
            return [
                'id' => $course->id,
                'name' => $course->name,
                'code' => $course->code,
                'color' => $course->color,
                'image' => $course->image,
                'department' => $course->department ? [
                    'id' => $course->department->id,
                    'name' => $course->department->name
                ] : null,
                'level' => $course->educationLevel ? [
                    'id' => $course->educationLevel->id,
                    'name' => $course->educationLevel->name
                ] : null,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'featured_courses' => $transformedCourses
            ]
        ]);
    }

    /**
     * Get courses by department id with pagination
     * 
     * @LRDdescription Get courses filtered by a specific department ID
     * @LRDparam page int The page number for pagination (default: 1)
     * @LRDparam per_page int Number of items per page (default: 6)
     * @LRDparam filter[educational_level_id] int Filter results by education level ID
     * @LRDparam filter[name] string Filter by course name (partial match)
     * @LRDresponses 200,404
     *
     * @param string $departmentId
     * @param Request $request
     * @return JsonResponse
     */
    public function getByDepartment(string $departmentId, Request $request): JsonResponse
    {
        $perPage = $request->input('per_page', 6);
        $page = $request->input('page', 1);

        // Get courses for specific department
        $courses = QueryBuilder::for(Course::class)
            ->with(['department', 'educationLevel'])
            ->where('educational_department_id', $departmentId)
            ->allowedFilters([
                AllowedFilter::exact('educational_level_id'),
                AllowedFilter::partial('name'),
            ])
            ->defaultSort('-created_at')
            ->paginate($perPage, ['*'], 'page', $page);

        // Transform courses data
        $transformedCourses = $courses->map(function ($course) {
            return [
                'id' => $course->id,
                'name' => $course->name,
                'code' => $course->code,
                'color' => $course->color,
                'image' => $course->image,
                'department' => $course->department ? [
                    'id' => $course->department->id,
                    'name' => $course->department->name
                ] : null,
                'level' => $course->educationLevel ? [
                    'id' => $course->educationLevel->id,
                    'name' => $course->educationLevel->name
                ] : null,
                'materials_count' => $course->materials->count(),
            ];
        });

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
                ]
            ]
        ]);
    }

    /**
     * Get courses by education level id with pagination
     * 
     * @LRDdescription Get courses filtered by a specific education level ID
     * @LRDparam page int The page number for pagination (default: 1)
     * @LRDparam per_page int Number of items per page (default: 6)
     * @LRDparam filter[educational_department_id] int Filter results by department ID
     * @LRDparam filter[name] string Filter by course name (partial match)
     * @LRDresponses 200,404
     *
     * @param string $levelId
     * @param Request $request
     * @return JsonResponse
     */
    public function getByLevel(string $levelId, Request $request): JsonResponse
    {
        $perPage = $request->input('per_page', 6);
        $page = $request->input('page', 1);

        // Get courses for specific education level
        $courses = QueryBuilder::for(Course::class)
            ->with(['department', 'educationLevel'])
            ->where('educational_level_id', $levelId)
            ->allowedFilters([
                AllowedFilter::exact('educational_department_id'),
                AllowedFilter::partial('name'),
            ])
            ->defaultSort('-created_at')
            ->paginate($perPage, ['*'], 'page', $page);

        // Transform courses data
        $transformedCourses = $courses->map(function ($course) {
            return [
                'id' => $course->id,
                'name' => $course->name,
                'code' => $course->code,
                'color' => $course->color,
                'image' => $course->image,
                'department' => $course->department ? [
                    'id' => $course->department->id,
                    'name' => $course->department->name
                ] : null,
                'level' => $course->educationLevel ? [
                    'id' => $course->educationLevel->id,
                    'name' => $course->educationLevel->name
                ] : null,
                'materials_count' => $course->materials->count(),
            ];
        });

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
                ]
            ]
        ]);
    }

    /**
     * Get all education levels for filtering
     * 
     * @LRDdescription Get a list of all education levels for use in filtering
     * @LRDresponses 200
     * 
     * @return JsonResponse
     */
    public function getEducationLevels(): JsonResponse
    {
        $levels = EducationLevel::select('id', 'name')->get();
        
        return response()->json([
            'success' => true,
            'data' => [
                'education_levels' => $levels
            ]
        ]);
    }

    /**
     * Get a single course by ID
     *
     * @LRDdescription Get detailed information about a specific course including materials, ideas, and instructors
     * @LRDresponses 200,404
     * 
     * @param string $id
     * @return JsonResponse
     */
    public function show(string $id): JsonResponse
    {
        // Find course by ID with relationships
        $course = Course::with(['department', 'educationLevel', 'materials', 'ideas', 'instructors'])
            ->findOrFail($id);

        // Transform course data
        $transformedCourse = [
            'id' => $course->id,
            'name' => $course->name,
            'code' => $course->code,
            'color' => $course->color,
            'image' => $course->image,
            'department' => $course->department ? [
                'id' => $course->department->id,
                'name' => $course->department->name
            ] : null,
            'level' => $course->educationLevel ? [
                'id' => $course->educationLevel->id,
                'name' => $course->educationLevel->name
            ] : null,
            'materials' => $course->materials->map(function ($material) {
                return [
                    'id' => $material->id,
                    'name' => $material->name,
                    'description' => $material->description,
                    'created_at' => $material->created_at,
                ];
            }),
            'ideas' => $course->ideas->map(function ($idea) {
                return [
                    'id' => $idea->id,
                    'title' => $idea->title,
                    'description' => $idea->description,
                    'created_at' => $idea->created_at,
                ];
            }),
            'instructors' => $course->instructors->map(function ($instructor) {
                return [
                    'id' => $instructor->id,
                    'name' => $instructor->name,
                    'email' => $instructor->email,
                    'avatar' => $instructor->avatar,
                    'type' => $instructor->type,
                    'semester_id' => $instructor->pivot->semester_id ?? null,
                ];
            }),
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'course' => $transformedCourse
            ]
        ]);
    }
}
