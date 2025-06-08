<?php

namespace App\Services\Tenant\Examination\AnswerMarkers;

use App\Models\Tenant\Examination\Question;

abstract class AnswerMarker
{
    /**
     * Mark the student's answer and calculate the awarded score.
     *
     * @param Question $question The question being answered
     * @param array $studentAnswer The student's answer data
     * @param float $maxMark The maximum mark for this question
     * @return array Array containing ['is_correct' => bool, 'awarded_mark' => float, 'feedback' => string]
     */
    abstract public function markAnswer(Question $question, array $studentAnswer, float $maxMark): array;

    /**
     * Get feedback message for correct answer.
     *
     * @return string
     */
    protected function getCorrectFeedback(): string
    {
        return __('examination.api.submit_answer.feedback.correct');
    }

    /**
     * Get feedback message for incorrect answer.
     *
     * @return string
     */
    protected function getIncorrectFeedback(): string
    {
        return __('examination.api.submit_answer.feedback.incorrect');
    }

    /**
     * Get feedback message for partially correct answer.
     *
     * @param float $percentage The percentage of correctness
     * @return string
     */
    protected function getPartialFeedback(float $percentage): string
    {
        return __('examination.api.submit_answer.feedback.partial', ['percentage' => round($percentage * 100)]);
    }
}
