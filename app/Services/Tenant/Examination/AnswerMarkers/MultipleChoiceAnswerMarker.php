<?php

namespace App\Services\Tenant\Examination\AnswerMarkers;

use App\Models\Tenant\Examination\Question;
use App\Models\Tenant\Examination\Choice;

class MultipleChoiceAnswerMarker extends AnswerMarker
{
    /**
     * Mark multiple choice answer.
     *
     * @param Question $question
     * @param array $studentAnswer
     * @param float $maxMark
     * @return array
     */
    public function markAnswer(Question $question, array $studentAnswer, float $maxMark): array
    {
        $choiceId = (int)$studentAnswer['choice_id'];
        
        // Find the selected choice
        $selectedChoice = $question->choices()->where('id', $choiceId)->first();
        
        if (!$selectedChoice) {
            return [
                'is_correct' => false,
                'awarded_mark' => 0,
                'feedback' => __('examination.api.submit_answer.feedback.invalid_choice'),
            ];
        }

        $isCorrect = $selectedChoice->is_correct;
        $awardedMark = $isCorrect ? $maxMark : 0;
        
        return [
            'is_correct' => $isCorrect,
            'awarded_mark' => $awardedMark,
            'feedback' => $isCorrect ? $this->getCorrectFeedback() : $this->getIncorrectFeedback(),
            'selected_choice' => [
                'id' => $selectedChoice->id,
                'text' => $selectedChoice->text,
                'is_correct' => $selectedChoice->is_correct,
            ],
        ];
    }
}
