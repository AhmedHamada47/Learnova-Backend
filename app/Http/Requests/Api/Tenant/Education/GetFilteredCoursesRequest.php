<?php

namespace App\Http\Requests\Api\Tenant\Education;

use Illuminate\Foundation\Http\FormRequest;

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
}
