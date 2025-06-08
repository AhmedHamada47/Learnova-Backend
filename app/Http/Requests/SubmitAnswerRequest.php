<?php

namespace App\Http\Requests;

use App\Enums\QuestionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitAnswerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        // Authorization is handled by the controller policy
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        // Get the student answer from route model binding
        $studentAnswer = $this->route('studentAnswer');


        if (!$studentAnswer || !$studentAnswer->question) {
            return [];
        }

        $questionType = $studentAnswer->question->type;
        $questionId = $studentAnswer->question->id;

        return match ($questionType) {
            QuestionType::MultipleChoice->value, QuestionType::TrueFalse->value => [
                'choice_id' => [
                    'required',
                    'integer',
                    'min:1',
                    Rule::exists('choices', 'id')->where(function ($query) use ($questionId) {
                        return $query->where('question_id', $questionId);
                    }),
                ],
            ],
            QuestionType::KeywordsEssay->value => [
                'text' => [
                    'required',
                    'string',
                    'min:10',
                    'max:5000',
                ],
            ],
            default => []
        };
    }

    /**
     * Get custom validation messages.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'choice_id.required' => __('examination.api.submit_answer.validation.choice_required'),
            'choice_id.integer' => __('examination.api.submit_answer.validation.choice_invalid'),
            'choice_id.min' => __('examination.api.submit_answer.validation.choice_positive'),
            'choice_id.exists' => __('examination.api.submit_answer.validation.choice_not_found'),

            'text.required' => __('examination.api.submit_answer.validation.text_required'),
            'text.string' => __('examination.api.submit_answer.validation.text_invalid'),
            'text.min' => __('examination.api.submit_answer.validation.text_min_length'),
            'text.max' => __('examination.api.submit_answer.validation.text_max_length'),
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array
     */
    public function attributes()
    {
        return [
            'choice_id' => __('examination.api.submit_answer.attributes.choice'),
            'text' => __('examination.api.submit_answer.attributes.text'),
        ];
    }

    /**
     * Handle a failed validation attempt.
     *
     * @param  \Illuminate\Contracts\Validation\Validator  $validator
     * @return void
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        $response = response()->json([
            'success' => false,
            'message' => __('examination.api.submit_answer.validation_failed'),
            'errors' => $validator->errors(),
        ], 422);

        throw new \Illuminate\Validation\ValidationException($validator, $response);
    }
}
