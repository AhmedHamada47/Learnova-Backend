<?php

namespace App\Http\Controllers\Api\Tenant\Education;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Tenant\Education\GetCoursesRequest;
use App\Http\Requests\Api\Tenant\Education\GetFeaturedCoursesRequest;
use App\Http\Requests\Api\Tenant\Education\GetDepartmentsRequest;
use App\Http\Requests\Api\Tenant\Education\GetCoursesByDepartmentRequest;
use App\Http\Requests\Api\Tenant\Education\GetCourseDetailsRequest;
use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\EducationDepartment;
use App\Models\Tenant\Education\EducationLevel;
use Illuminate\Http\JsonResponse;
use Spatie\QueryBuilder\QueryBuilder;
use Spatie\QueryBuilder\AllowedFilter;
use Illuminate\Http\Request;
use App\Http\Requests\Api\Tenant\Education\GetFilteredCoursesRequest;

class CourseController extends Controller
{
    /**
     * Display a listing of all courses for home page.
     *
     * @return JsonResponse
     */
    public function index(GetCoursesRequest $request): JsonResponse
    {
        // Get all courses with their departments and education levels
        $courses = Course::with(['department', 'educationLevel', 'media'])
            ->latest()
            ->get()
            ->map(function ($course) {
                return [
                    'id' => $course->id,
                    'name' => $course->name,
                    'code' => $course->code,
                    'color' => $course->color,
                    'image' => $course->image,
                    'department' => $course->department ? [
                        'id' => $course->department->id,
                        'name' => $course->department->name,
                        'color' => $course->department->color,
                    ] : null,
                    'education_level' => $course->educationLevel ? [
                        'id' => $course->educationLevel->id,
                        'name' => $course->educationLevel->name,
                    ] : null,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $courses,
        ]);
    }

    /**
     * Display a listing of featured courses.
     *
     * @return JsonResponse
     */
    public function featured(GetFeaturedCoursesRequest $request): JsonResponse
    {
        // Get 6 featured courses (we can later add a featured field to the courses table)
        $featuredCourses = Course::with(['department', 'educationLevel', 'media'])
            ->latest()
            ->limit(6)
            ->get()
            ->map(function ($course) {
                return [
                    'id' => $course->id,
                    'name' => $course->name,
                    'code' => $course->code,
                    'color' => $course->color,
                    'image' => $course->image,
                    'department' => $course->department ? [
                        'id' => $course->department->id,
                        'name' => $course->department->name,
                        'color' => $course->department->color,
                    ] : null,
                    'education_level' => $course->educationLevel ? [
                        'id' => $course->educationLevel->id,
                        'name' => $course->educationLevel->name,
                    ] : null,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $featuredCourses,
        ]);
    }

    /**
     * Display courses by department.
     *
     * @param GetCoursesByDepartmentRequest $request
     * @return JsonResponse
     */
    public function byDepartment(GetCoursesByDepartmentRequest $request): JsonResponse
    {
        $departmentId = $request->input('department_id');

        $query = Course::with(['department', 'educationLevel', 'media']);
        
        if ($departmentId) {
            $query->where('educational_department_id', $departmentId);
        }
        
        $courses = $query->latest()->get()->map(function ($course) {
            return [
                'id' => $course->id,
                'name' => $course->name,
                'code' => $course->code,
                'color' => $course->color,
                'image' => $course->image,
                'department' => $course->department ? [
                    'id' => $course->department->id,
                    'name' => $course->department->name,
                    'color' => $course->department->color,
                ] : null,
                'education_level' => $course->educationLevel ? [
                    'id' => $course->educationLevel->id,
                    'name' => $course->educationLevel->name,
                ] : null,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $courses,
        ]);
    }

    /**
     * Get all departments with their courses count.
     *
     * @return JsonResponse
     */
    public function departments(GetDepartmentsRequest $request): JsonResponse
    {
        $departments = EducationDepartment::withCount('courses')
            ->get()
            ->map(function ($department) {
                return [
                    'id' => $department->id,
                    'name' => $department->name,
                    'color' => $department->color,
                    'courses_count' => $department->courses_count,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $departments,
        ]);
    }

    /**
     * Get a specific course with its details.
     *
     * @param GetCourseDetailsRequest $request
     * @param Course $course
     * @return JsonResponse
     */
    public function show(GetCourseDetailsRequest $request, Course $course): JsonResponse
    {
        $course->load(['department', 'educationLevel', 'materials', 'ideas', 'media']);

        $courseData = [
            'id' => $course->id,
            'name' => $course->name,
            'code' => $course->code,
            'color' => $course->color,
            'image' => $course->image,
            'department' => $course->department ? [
                'id' => $course->department->id,
                'name' => $course->department->name,
                'color' => $course->department->color,
            ] : null,
            'education_level' => $course->educationLevel ? [
                'id' => $course->educationLevel->id,
                'name' => $course->educationLevel->name,
            ] : null,
            'materials_count' => $course->materials->count(),
            'ideas_count' => $course->ideas->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => $courseData,
        ]);
    }
    
    /**
     * Get courses with filtering and pagination using Spatie Query Builder
     * 
     * @param GetFilteredCoursesRequest $request
     * @return JsonResponse
     */
    public function filter(GetFilteredCoursesRequest $request): JsonResponse
    {
        // Define the base query
        $query = QueryBuilder::for(Course::class)
            ->allowedFilters([
                'name',
                'code',
                AllowedFilter::exact('educational_level_id'),
                AllowedFilter::exact('educational_department_id'),
            ])
            ->allowedSorts(['name', 'code', 'created_at'])
            ->with(['department', 'educationLevel', 'media']);
        
        // Get the count before pagination
        $totalCount = $query->count();
        
        // Apply pagination - default to 6 items per page
        $perPage = $request->input('per_page', 6);
        $courses = $query->paginate($perPage);
        
        // Format the response
        $formattedCourses = $courses->map(function ($course) {
            return [
                'id' => $course->id,
                'name' => $course->name,
                'code' => $course->code,
                'color' => $course->color,
                'image' => $course->image,
                'department' => $course->department ? [
                    'id' => $course->department->id,
                    'name' => $course->department->name,
                    'color' => $course->department->color,
                ] : null,
                'education_level' => $course->educationLevel ? [
                    'id' => $course->educationLevel->id,
                    'name' => $course->educationLevel->name,
                ] : null,
            ];
        });
        
        // Include pagination metadata
        $pagination = [
            'total' => $courses->total(),
            'per_page' => $courses->perPage(),
            'current_page' => $courses->currentPage(),
            'last_page' => $courses->lastPage(),
            'from' => $courses->firstItem(),
            'to' => $courses->lastItem(),
        ];
        
        return response()->json([
            'success' => true,
            'data' => $formattedCourses,
            'pagination' => $pagination,
            'total_count' => $totalCount,
        ]);
    }
    
    /**
     * Get all education levels
     * 
     * @return JsonResponse
     */
    public function educationLevels(): JsonResponse
    {
        $levels = EducationLevel::withCount('courses')->get();
        
        $formattedLevels = $levels->map(function ($level) {
            return [
                'id' => $level->id,
                'name' => $level->name,
                'courses_count' => $level->courses_count,
            ];
        });
        
        return response()->json([
            'success' => true,
            'data' => $formattedLevels,
        ]);
    }
    
    /**
     * Get paginated courses without filtering
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function paginate(Request $request): JsonResponse
    {
        // Apply pagination - default to 6 items per page
        $perPage = $request->input('per_page', 6);
        $courses = Course::with(['department', 'educationLevel', 'media'])
            ->latest()
            ->paginate($perPage);
        
        // Format the response
        $formattedCourses = $courses->map(function ($course) {
            return [
                'id' => $course->id,
                'name' => $course->name,
                'code' => $course->code,
                'color' => $course->color,
                'image' => $course->image,
                'department' => $course->department ? [
                    'id' => $course->department->id,
                    'name' => $course->department->name,
                    'color' => $course->department->color,
                ] : null,
                'education_level' => $course->educationLevel ? [
                    'id' => $course->educationLevel->id,
                    'name' => $course->educationLevel->name,
                ] : null,
            ];
        });
        
        // Include pagination metadata
        $pagination = [
            'total' => $courses->total(),
            'per_page' => $courses->perPage(),
            'current_page' => $courses->currentPage(),
            'last_page' => $courses->lastPage(),
            'from' => $courses->firstItem(),
            'to' => $courses->lastItem(),
        ];
        
        return response()->json([
            'success' => true,
            'data' => $formattedCourses,
            'pagination' => $pagination,
        ]);
    }
    
    /**
     * Filter courses by educational level
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function filterByEducationalLevel(Request $request): JsonResponse
    {
        // Get the educational level ID
        $educationalLevelId = $request->input('educational_level_id');
        
        // Define the base query
        $query = QueryBuilder::for(Course::class)
            ->allowedFilters([
                AllowedFilter::exact('educational_level_id'),
            ])
            ->with(['department', 'educationLevel', 'media']);
        
        // If educational level ID is provided directly, apply it
        if ($educationalLevelId) {
            $query->where('educational_level_id', $educationalLevelId);
        }
        
        // Get the count before pagination
        $totalCount = $query->count();
        
        // Apply pagination - default to 6 items per page
        $perPage = $request->input('per_page', 6);
        $courses = $query->latest()->paginate($perPage);
        
        // Format the response
        $formattedCourses = $courses->map(function ($course) {
            return [
                'id' => $course->id,
                'name' => $course->name,
                'code' => $course->code,
                'color' => $course->color,
                'image' => $course->image,
                'department' => $course->department ? [
                    'id' => $course->department->id,
                    'name' => $course->department->name,
                    'color' => $course->department->color,
                ] : null,
                'education_level' => $course->educationLevel ? [
                    'id' => $course->educationLevel->id,
                    'name' => $course->educationLevel->name,
                ] : null,
            ];
        });
        
        // Include pagination metadata
        $pagination = [
            'total' => $courses->total(),
            'per_page' => $courses->perPage(),
            'current_page' => $courses->currentPage(),
            'last_page' => $courses->lastPage(),
            'from' => $courses->firstItem(),
            'to' => $courses->lastItem(),
        ];
        
        return response()->json([
            'success' => true,
            'data' => $formattedCourses,
            'pagination' => $pagination,
            'total_count' => $totalCount,
        ]);
    }
}
