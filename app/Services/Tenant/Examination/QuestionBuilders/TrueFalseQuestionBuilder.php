<?php

namespace App\Services\Tenant\Examination\QuestionBuilders;

use App\Models\Tenant\Examination\Question;

class TrueFalseQuestionBuilder extends QuestionBuilder
{
    /**
     * Build the question data structure for true/false questions.
     *
     * @param Question $question
     * @return array
     */
    public function buildQuestionData(Question $question): array
    {
        $data = $this->getBaseQuestionData($question);
        
        // Add choices for true/false questions (should be exactly 2: True and False)
        $data['choices'] = $question->choices()
            ->orderBy('order')
            ->get()
            ->map(function ($choice) {
                return [
                    'id' => $choice->id,
                    'text' => $choice->text,
                    'order' => $choice->order,
                    // Note: is_correct is intentionally excluded for student API
                    // It will be included in revision mode if permitted
                ];
            })
            ->toArray();

        // Set answer placeholder
        $data['answer_placeholder'] = $this->createAnswerPlaceholder();

        return $data;
    }

    /**
     * Create answer placeholder for true/false questions.
     *
     * @return array
     */
    protected function createAnswerPlaceholder(): array
    {
        return [
            'type' => 'true_false',
            'selected_choice_id' => null,
            'time_taken_to_answer' => null,
            'is_correct' => null,
            'student_awarded_mark' => null,
        ];
    }

    /**
     * Build question data with correct answers for revision mode.
     *
     * @param Question $question
     * @param bool $showCorrectAnswers
     * @param bool $showExplanation
     * @return array
     */
    public function buildRevisionData(Question $question, bool $showCorrectAnswers = false, bool $showExplanation = false): array
    {
        $data = $this->buildQuestionData($question);

        if ($showCorrectAnswers) {
            // Add is_correct field to choices
            $data['choices'] = $question->choices()
                ->orderBy('order')
                ->get()
                ->map(function ($choice) {
                    return [
                        'id' => $choice->id,
                        'text' => $choice->text,
                        'order' => $choice->order,
                        'is_correct' => $choice->is_correct,
                    ];
                })
                ->toArray();
        }

        if (!$showExplanation) {
            $data['explanation_text'] = null;
        }

        return $data;
    }
}
