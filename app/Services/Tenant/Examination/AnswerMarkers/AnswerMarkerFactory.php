<?php

namespace App\Services\Tenant\Examination\AnswerMarkers;

use App\Enums\QuestionType;
use App\Models\Tenant\Examination\Question;
use InvalidArgumentException;

class AnswerMarkerFactory
{
    /**
     * Get the appropriate answer marker based on question type.
     *
     * @param string $questionType
     * @return AnswerMarker
     * @throws InvalidArgumentException
     */
    public static function getMarker(string $questionType): AnswerMarker
    {
        return match ($questionType) {
            QuestionType::MultipleChoice->value => new MultipleChoiceAnswerMarker(),
            QuestionType::TrueFalse->value => new TrueFalseAnswerMarker(),
            QuestionType::KeywordsEssay->value => new KeywordsEssayAnswerMarker(),
            default => throw new InvalidArgumentException("Unsupported question type for marking: {$questionType}")
        };
    }

    /**
     * Mark answer using the appropriate marker.
     *
     * @param Question $question
     * @param array $studentAnswer
     * @param float $maxMark
     * @return array
     * @throws InvalidArgumentException
     */
    public static function markAnswer(Question $question, array $studentAnswer, float $maxMark): array
    {
        $marker = self::getMarker($question->type);
        return $marker->markAnswer($question, $studentAnswer, $maxMark);
    }

    /**
     * Get all supported question types for answer marking.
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
