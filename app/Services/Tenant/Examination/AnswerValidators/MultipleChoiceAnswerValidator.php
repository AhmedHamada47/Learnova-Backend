<?php

namespace App\Services\Tenant\Examination\AnswerValidators;

use InvalidArgumentException;

class MultipleChoiceAnswerValidator extends AnswerValidator
{
    /**
     * Validate multiple choice answer data format.
     *
     * @param array $answerData
     * @return bool
     * @throws InvalidArgumentException
     */
    public function validateAnswer(array $answerData): bool
    {
        // Check if choice_id is present
        if (!isset($answerData['choice_id'])) {
            throw new InvalidArgumentException(__('examination.api.submit_answer.validation.choice_required'));
        }

        // Check if choice_id is a valid integer
        if (!is_numeric($answerData['choice_id']) || (int)$answerData['choice_id'] != $answerData['choice_id']) {
            throw new InvalidArgumentException(__('examination.api.submit_answer.validation.choice_invalid'));
        }

        // Check if choice_id is positive
        if ((int)$answerData['choice_id'] <= 0) {
            throw new InvalidArgumentException(__('examination.api.submit_answer.validation.choice_positive'));
        }

        return true;
    }

    /**
     * Get validation error messages for multiple choice answers.
     *
     * @return array
     */
    public function getValidationMessages(): array
    {
        return [
            'choice_required' => __('examination.api.submit_answer.validation.choice_required'),
            'choice_invalid' => __('examination.api.submit_answer.validation.choice_invalid'),
            'choice_positive' => __('examination.api.submit_answer.validation.choice_positive'),
        ];
    }

    /**
     * Get the expected answer format description for multiple choice questions.
     *
     * @return string
     */
    public function getExpectedFormat(): string
    {
        return __('examination.api.submit_answer.format.multiple_choice');
    }
}
