<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\CourseController as BaseController;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * This is a proxy controller to ensure compatibility across case-sensitive environments.
 * It delegates all calls to the lowercase version of the controller.
 * 
 * This is necessary because:
 * 1. Windows file systems are case-insensitive, so both Api and API access the same file
 * 2. Linux file systems (production) are case-sensitive, so Api and API are different directories
 * 3. Some route definitions use API (uppercase) while others use Api (lowercase)
 */
class CourseController extends Controller
{
    protected $baseController;
    
    public function __construct()
    {
        $this->baseController = app()->make(BaseController::class);
    }

    /**
     * Pass all method calls to the base controller
     */
    public function __call($method, $parameters)
    {
        return $this->baseController->$method(...$parameters);
    }
    
    /**
     * Display a listing of all courses for home page.
     */
    public function index(Request $request): JsonResponse
    {
        return $this->baseController->index($request);
    }
    
    /**
     * Display a listing of featured courses.
     */
    public function featured(Request $request): JsonResponse
    {
        return $this->baseController->featured($request);
    }
    
    /**
     * Get a specific course with its details.
     */
    public function show(Request $request, $id): JsonResponse
    {
        // Get the course model
        $course = \App\Models\Tenant\Education\Course::findOrFail($id);
        return $this->baseController->show($request, $course);
    }
}
