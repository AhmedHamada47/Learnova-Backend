<?php

namespace App\Services\Tenant\Examination\AnswerMarkers;

use App\Models\Tenant\Examination\Question;

class KeywordsEssayAnswerMarker extends AnswerMarker
{
    /**
     * Mark keywords essay answer.
     *
     * @param Question $question
     * @param array $studentAnswer
     * @param float $maxMark
     * @return array
     */
    public function markAnswer(Question $question, array $studentAnswer, float $maxMark): array
    {
        $text = trim($studentAnswer['text']);
        $keywords = $question->extra_info['keywords'] ?? [];
        
        if (empty($keywords)) {
            // If no keywords defined, give full marks for any non-empty text
            return [
                'is_correct' => !empty($text),
                'awarded_mark' => !empty($text) ? $maxMark : 0,
                'feedback' => !empty($text) ? $this->getCorrectFeedback() : $this->getIncorrectFeedback(),
                'keywords_matched' => [],
                'total_keywords' => 0,
                'match_percentage' => !empty($text) ? 100 : 0,
            ];
        }

        // Check for keyword matches (case-insensitive)
        $matchedKeywords = [];
        $textLower = strtolower($text);
        
        foreach ($keywords as $keyword) {
            $keywordLower = strtolower(trim($keyword));
            if (!empty($keywordLower) && strpos($textLower, $keywordLower) !== false) {
                $matchedKeywords[] = $keyword;
            }
        }

        $matchCount = count($matchedKeywords);
        $totalKeywords = count($keywords);
        $matchPercentage = $totalKeywords > 0 ? ($matchCount / $totalKeywords) : 0;
        
        // Determine correctness and award marks based on match percentage
        // Full marks: 80%+ keywords matched
        // Partial marks: 50-79% keywords matched
        // Zero marks: <50% keywords matched
        $isCorrect = $matchPercentage >= 0.8;
        $awardedMark = 0;
        
        if ($matchPercentage >= 0.8) {
            $awardedMark = $maxMark; // Full marks
        } elseif ($matchPercentage >= 0.5) {
            $awardedMark = $maxMark * $matchPercentage; // Partial marks
        }
        // else: zero marks
        
        // Generate feedback
        $feedback = '';
        if ($matchPercentage >= 0.8) {
            $feedback = $this->getCorrectFeedback();
        } elseif ($matchPercentage >= 0.5) {
            $feedback = $this->getPartialFeedback($matchPercentage);
        } else {
            $feedback = $this->getIncorrectFeedback();
        }
        
        return [
            'is_correct' => $isCorrect,
            'awarded_mark' => round($awardedMark, 2),
            'feedback' => $feedback,
            'keywords_matched' => $matchedKeywords,
            'total_keywords' => $totalKeywords,
            'match_percentage' => round($matchPercentage * 100, 1),
        ];
    }
}
