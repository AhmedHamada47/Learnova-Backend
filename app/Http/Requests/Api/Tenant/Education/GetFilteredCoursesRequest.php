<?php

namespace App\Http\Requests\Api\Tenant\Education;

use Illuminate\Foundation\Http\FormRequest;

/**
 * @LRDpriority 1
 * @LRDdescription Filter courses with various criteria and pagination
 * @LRDresponses 200 401 422
 */
class GetFilteredCoursesRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'filter.name' => 'nullable|string|max:100',
            'filter.code' => 'nullable|string|max:50',
            'filter.educational_level_id' => 'nullable|integer|exists:education_levels,id',
            'filter.educational_department_id' => 'nullable|integer|exists:education_departments,id',
            'sort' => 'nullable|string|in:name,-name,code,-code,created_at,-created_at',
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ];
    }

    /**
     * Get query parameters documentation
     *
     * @return array<string, array>
     */
    public function queryParameters(): array
    {
        return [
            'filter[name]' => [
                'description' => 'Filter courses by name (partial match)',
                'example' => 'Math',
            ],
            'filter[code]' => [
                'description' => 'Filter courses by code (partial match)',
                'example' => 'MATH101',
            ],
            'filter[educational_level_id]' => [
                'description' => 'Filter courses by education level ID (exact match)',
                'example' => 1,
            ],
            'filter[educational_department_id]' => [
                'description' => 'Filter courses by department ID (exact match)',
                'example' => 2,
            ],
            'sort' => [
                'description' => 'Sort results by field (prefix with - for descending)',
                'example' => '-created_at',
            ],
            'per_page' => [
                'description' => 'Number of results per page (default: 6)',
                'example' => 10,
            ],
            'page' => [
                'description' => 'Page number for pagination (default: 1)',
                'example' => 1,
            ],
        ];
    }

    /**
     * Get response example for this request
     *
     * @return array
     */
    public function responseExample(): array
    {
        return [
            'success' => true,
            'data' => [
                [
                    'id' => 1,
                    'name' => 'Mathematics 101',
                    'code' => 'MATH101',
                    'color' => '#4287f5',
                    'image' => 'https://example.com/math.jpg',
                    'department' => [
                        'id' => 2,
                        'name' => 'Mathematics Department',
                        'color' => '#3a7be0',
                    ],
                    'education_level' => [
                        'id' => 1,
                        'name' => 'Undergraduate',
                    ],
                ],
                // More courses...
            ],
            'pagination' => [
                'total' => 25,
                'per_page' => 6,
                'current_page' => 1,
                'last_page' => 5,
                'from' => 1,
                'to' => 6,
            ],
            'total_count' => 25,
        ];
    }
}
