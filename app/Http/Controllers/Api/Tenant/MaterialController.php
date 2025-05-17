<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Resources\CourseMaterialResource;
use App\Models\Tenant\Education\CourseMaterial;
use App\Models\Tenant\Education\Course;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;

/**
 * @LRDpriority 1
 * @LRDgroup Material APIs
 */
class MaterialController extends Controller
{
    /**
     * Get all materials for a specific course
     *
     * @LRDpriority 1
     * @LRDdescription Retrieves all materials for a specific course by course ID
     * 
     * @param Request $request
     * @param int|string $courseId
     * @return JsonResponse
     */
    public function getContent(Request $request, $courseId): JsonResponse
    {
        // Validate course exists
        $course = Course::find($courseId);
        if (!$course) {
            return response()->json([
                'success' => false,
                'message' => 'Course not found',
                'data' => null,
            ], 404);
        }

        // Get course materials with pagination
        $materials = CourseMaterial::where('course_id', $courseId)
            ->with(['course', 'user', 'courseIdea'])
            ->latest()
            ->paginate($request->input('per_page', 15))
            ->appends($request->query());

        // Load media for each material if collection is not empty
        if ($materials->isNotEmpty()) {
            $materials->getCollection()->each(function ($material) {
                // Explicitly load media based on type using accessor methods
                switch ($material->type) {
                    case 'Pdf':
                        $material->document = $material->getDocumentAttribute();
                        break;
                    case 'Audio':
                        $material->audio = $material->getAudioAttribute();
                        break;
                    case 'Image':
                        $material->image = $material->getImageAttribute();
                        break;
                    case 'YoutubeVideo':
                        // For YouTube videos, use the external_url property
                        $material->media_url = $material->external_url;
                        break;
                    default:
                        // For text or other types, no media URL needed
                        break;
                }
            });
        }

        // Transform the materials using CourseMaterialResource
        $resourceCollection = CourseMaterialResource::collection($materials->getCollection());

        // Return in the same format with pagination metadata
        return response()->json([
            'success' => true,
            'data' => [
                'current_page' => $materials->currentPage(),
                'data' => $resourceCollection,
                'first_page_url' => $materials->url(1),
                'from' => $materials->firstItem(),
                'last_page' => $materials->lastPage(),
                'last_page_url' => $materials->url($materials->lastPage()),
                'next_page_url' => $materials->nextPageUrl(),
                'path' => $materials->path(),
                'per_page' => $materials->perPage(),
                'prev_page_url' => $materials->previousPageUrl(),
                'to' => $materials->lastItem(),
                'total' => $materials->total(),
            ],
        ]);
    }

    /**
     * Get specific material by ID
     *
     * @LRDpriority 2
     * @LRDdescription Retrieves a specific material by its ID
     * 
     * @param int|string $id
     * @return JsonResponse
     */
    public function getItem($id): JsonResponse
    {
        $material = CourseMaterial::with(['course', 'user', 'courseIdea'])
            ->find($id);

        if (!$material) {
            return response()->json([
                'success' => false,
                'message' => 'Material not found',
                'data' => null,
            ], 404);
        }

        // Explicitly load media based on type
        // This will use the accessor methods in the model
        switch ($material->type) {
            case 'Pdf':
                $material->document = $material->getDocumentAttribute();
                break;
            case 'Audio':
                $material->audio = $material->getAudioAttribute();
                break;
            case 'Image':
                $material->image = $material->getImageAttribute();
                break;
            case 'YoutubeVideo':
                // For YouTube videos, use the external_url property
                $material->media_url = $material->external_url;
                break;
            default:
                // For text or other types, no media URL needed
                break;
        }

        // Transform using resource
        $resourceItem = new CourseMaterialResource($material);

        return response()->json([
            'success' => true,
            'data' => $resourceItem,
        ]);
    }
}
