<?php

namespace App\Services\Tenant\Examination\QuestionBuilders;

use App\Models\Tenant\Examination\Question;

abstract class QuestionBuilder
{
    /**
     * Build the question data structure for API response.
     *
     * @param Question $question The question model instance
     * @return array The formatted question data
     */
    abstract public function buildQuestionData(Question $question): array;

    /**
     * Get the base question data that is common to all question types.
     *
     * @param Question $question
     * @return array
     */
    protected function getBaseQuestionData(Question $question): array
    {
        return [
            'id' => $question->id,
            'name' => $question->name,
            'text' => $question->text,
            'type' => $question->type,
            'hardness' => $question->hardness,
            'explanation_text' => $question->explanation_text,
            'image' => $question->image, // Uses the existing getImageAttribute
            'extra_info' => $question->extra_info,
            'course_idea' => $question->courseIdea ? [
                'id' => $question->courseIdea->id,
                'name' => $question->courseIdea->name,
            ] : null,
            'answer_placeholder' => null, // Will be set by concrete implementations
        ];
    }

    /**
     * Create answer placeholder structure for student answers.
     *
     * @return array
     */
    abstract protected function createAnswerPlaceholder(): array;
}
