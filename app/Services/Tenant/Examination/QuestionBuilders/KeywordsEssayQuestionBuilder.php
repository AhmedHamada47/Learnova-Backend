<?php

namespace App\Services\Tenant\Examination\QuestionBuilders;

use App\Models\Tenant\Examination\Question;

class KeywordsEssayQuestionBuilder extends QuestionBuilder
{
    /**
     * Build the question data structure for keywords essay questions.
     *
     * @param Question $question
     * @return array
     */
    public function buildQuestionData(Question $question): array
    {
        $data = $this->getBaseQuestionData($question);
        
        // For essay questions, we don't have choices but we may have keywords info
        $data['choices'] = null;
        
        // Extract keywords from extra_info if available (for grading hints)
        // Note: Keywords are not exposed to students during exam, only for grading
        $data['keywords_count'] = 0;
        if (isset($question->extra_info['keywords']) && is_array($question->extra_info['keywords'])) {
            $data['keywords_count'] = count($question->extra_info['keywords']);
        }

        // Set answer placeholder
        $data['answer_placeholder'] = $this->createAnswerPlaceholder();

        return $data;
    }

    /**
     * Create answer placeholder for keywords essay questions.
     *
     * @return array
     */
    protected function createAnswerPlaceholder(): array
    {
        return [
            'type' => 'keywords_essay',
            'essay_text' => '',
            'time_taken_to_answer' => null,
            'is_correct' => null,
            'student_awarded_mark' => null,
            'keywords_matched' => null, // Will be populated after grading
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
            // For essay questions, show the expected keywords if available
            if (isset($question->extra_info['keywords']) && is_array($question->extra_info['keywords'])) {
                $data['expected_keywords'] = $question->extra_info['keywords'];
            }
        }

        if (!$showExplanation) {
            $data['explanation_text'] = null;
        }

        return $data;
    }
}
