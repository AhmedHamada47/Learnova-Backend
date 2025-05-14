<?php

namespace App\Http\Requests\Api\Tenant\Education;

use Illuminate\Foundation\Http\FormRequest;

class GetFeaturedCoursesRequest extends FormRequest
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
        return [];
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
        return [];
    }

    /**
     * @return string
     */
    public function description(): string
    {
        return 'Get featured courses for the home page display';
    }
}
