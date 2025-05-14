<?php

namespace App\Http\Requests\Api\Tenant\Education;

use Illuminate\Foundation\Http\FormRequest;

class GetCoursesByDepartmentRequest extends FormRequest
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
            'department_id' => 'nullable|integer|exists:education_departments,id',
        ];
    }

    /**
     * @return string[]
     */
    public function bodyParameters(): array
    {
        return [];
    }

    /**
     * @return string[]
     */
    public function queryParameters(): array
    {
        return [
            'department_id' => [
                'description' => 'Filter courses by department ID',
                'example' => 1,
            ],
        ];
    }

    /**
     * @return string
     */
    public function description(): string
    {
        return 'Get courses filtered by department';
    }
}
