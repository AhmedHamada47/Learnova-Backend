<?php

namespace App\Services\Tenant\Examination\AnswerValidators;

use InvalidArgumentException;

class KeywordsEssayAnswerValidator extends AnswerValidator
{
    /**
     * Validate keywords essay answer data format.
     *
     * @param array $answerData
     * @return bool
     * @throws InvalidArgumentException
     */
    public function validateAnswer(array $answerData): bool
    {
        // Check if text is present
        if (!isset($answerData['text'])) {
            throw new InvalidArgumentException(__('examination.api.submit_answer.validation.text_required'));
        }

        // Check if text is a string
        if (!is_string($answerData['text'])) {
            throw new InvalidArgumentException(__('examination.api.submit_answer.validation.text_invalid'));
        }

        // Check minimum length
        $text = trim($answerData['text']);
        if (strlen($text) < 10) {
            throw new InvalidArgumentException(__('examination.api.submit_answer.validation.text_min_length'));
        }

        // Check maximum length
        if (strlen($text) > 5000) {
            throw new InvalidArgumentException(__('examination.api.submit_answer.validation.text_max_length'));
        }

        return true;
    }

    /**
     * Get validation error messages for essay answers.
     *
     * @return array
     */
    public function getValidationMessages(): array
    {
        return [
            'text_required' => __('examination.api.submit_answer.validation.text_required'),
            'text_invalid' => __('examination.api.submit_answer.validation.text_invalid'),
            'text_min_length' => __('examination.api.submit_answer.validation.text_min_length'),
            'text_max_length' => __('examination.api.submit_answer.validation.text_max_length'),
        ];
    }

    /**
     * Get the expected answer format description for essay questions.
     *
     * @return string
     */
    public function getExpectedFormat(): string
    {
        return __('examination.api.submit_answer.format.keywords_essay');
    }
}
