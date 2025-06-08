<?php

namespace App\Services\Tenant\Examination\AnswerValidators;

use App\Enums\QuestionType;
use InvalidArgumentException;

class AnswerValidatorFactory
{
    /**
     * Get the appropriate answer validator based on question type.
     *
     * @param string $questionType
     * @return AnswerValidator
     * @throws InvalidArgumentException
     */
    public static function getValidator(string $questionType): AnswerValidator
    {
        return match ($questionType) {
            QuestionType::MultipleChoice->value => new MultipleChoiceAnswerValidator(),
            QuestionType::TrueFalse->value => new TrueFalseAnswerValidator(),
            QuestionType::KeywordsEssay->value => new KeywordsEssayAnswerValidator(),
            default => throw new InvalidArgumentException("Unsupported question type: {$questionType}")
        };
    }

    /**
     * Validate answer data using the appropriate validator.
     *
     * @param string $questionType
     * @param array $answerData
     * @return bool
     * @throws InvalidArgumentException
     */
    public static function validateAnswer(string $questionType, array $answerData): bool
    {
        $validator = self::getValidator($questionType);
        return $validator->validateAnswer($answerData);
    }

    /**
     * Get all supported question types for answer validation.
     *
     * @return array
     */
    public static function getSupportedTypes(): array
    {
        return [
            QuestionType::MultipleChoice->value,
            QuestionType::TrueFalse->value,
            QuestionType::KeywordsEssay->value,
        ];
    }

    /**
     * Get expected format for a specific question type.
     *
     * @param string $questionType
     * @return string
     * @throws InvalidArgumentException
     */
    public static function getExpectedFormat(string $questionType): string
    {
        $validator = self::getValidator($questionType);
        return $validator->getExpectedFormat();
    }
}
