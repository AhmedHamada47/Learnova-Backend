<?php

namespace App\Services\Tenant\Examination\QuestionBuilders;

use App\Enums\QuestionType;
use App\Models\Tenant\Examination\Question;
use InvalidArgumentException;

class QuestionBuilderFactory
{
    /**
     * Get the appropriate question builder based on question type.
     *
     * @param Question $question
     * @return QuestionBuilder
     * @throws InvalidArgumentException
     */
    public static function getBuilder(Question $question): QuestionBuilder
    {
        return self::getBuilderByType($question->type);
    }

    /**
     * Get the appropriate question builder based on question type string.
     *
     * @param string $type
     * @return QuestionBuilder
     * @throws InvalidArgumentException
     */
    public static function getBuilderByType(string $type): QuestionBuilder
    {
        return match ($type) {
            QuestionType::MultipleChoice->value => new MultipleChoiceQuestionBuilder(),
            QuestionType::TrueFalse->value => new TrueFalseQuestionBuilder(),
            QuestionType::KeywordsEssay->value => new KeywordsEssayQuestionBuilder(),
            default => throw new InvalidArgumentException("Unsupported question type: {$type}")
        };
    }

    /**
     * Build question data using the appropriate builder.
     *
     * @param Question $question
     * @return array
     * @throws InvalidArgumentException
     */
    public static function buildQuestionData(Question $question): array
    {
        $builder = self::getBuilder($question);
        return $builder->buildQuestionData($question);
    }

    /**
     * Build revision question data using the appropriate builder.
     *
     * @param Question $question
     * @param bool $showCorrectAnswers
     * @param bool $showExplanation
     * @return array
     * @throws InvalidArgumentException
     */
    public static function buildRevisionData(Question $question, bool $showCorrectAnswers = false, bool $showExplanation = false): array
    {
        $builder = self::getBuilder($question);
        
        // Check if the builder supports revision data
        if (method_exists($builder, 'buildRevisionData')) {
            return $builder->buildRevisionData($question, $showCorrectAnswers, $showExplanation);
        }
        
        // Fallback to regular data if revision method not available
        return $builder->buildQuestionData($question);
    }

    /**
     * Get all supported question types.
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
}
