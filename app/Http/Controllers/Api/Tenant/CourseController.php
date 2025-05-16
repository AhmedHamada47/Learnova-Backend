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

class CourseController extends Controller
{
    /**
     * Retrieve all courses with pagination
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
     * @param Request $request
     * @return JsonResponse
     */
    public function search(Request $request): JsonResponse
    {
        $query = $request->input('query', '');
        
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
     * @param Request $request
     * @param int $levelId
     * @return JsonResponse
     */
    public function byEducationLevel(Request $request, int $levelId): JsonResponse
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
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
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
