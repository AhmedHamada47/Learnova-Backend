<?php

namespace App\Services\Tenant\Examination\AnswerValidators;

abstract class AnswerValidator
{
    /**
     * Validate the answer data format for the specific question type.
     *
     * @param array $answerData The answer data to validate
     * @return bool True if valid, throws exception if invalid
     * @throws \InvalidArgumentException If validation fails
     */
    abstract public function validateAnswer(array $answerData): bool;

    /**
     * Get validation error messages for this validator type.
     *
     * @return array
     */
    abstract public function getValidationMessages(): array;

    /**
     * Get the expected answer format description for this validator.
     *
     * @return string
     */
    abstract public function getExpectedFormat(): string;
}
