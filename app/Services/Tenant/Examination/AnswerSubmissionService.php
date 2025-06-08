<?php

namespace App\Services\Tenant\Examination;

use App\Models\Tenant\Examination\OnlineExamStudentAnswer;
use App\Models\Tenant\Examination\OnlinePassedExam;
use App\Services\Tenant\Examination\AnswerValidators\AnswerValidatorFactory;
use App\Services\Tenant\Examination\AnswerMarkers\AnswerMarkerFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;
use Carbon\Carbon;

class AnswerSubmissionService
{
    protected $questionCacheService;

    public function __construct(QuestionCacheService $questionCacheService)
    {
        $this->questionCacheService = $questionCacheService;
    }

    /**
     * Submit and process a student's answer.
     *
     * @param OnlineExamStudentAnswer $studentAnswer
     * @param array $answerData
     * @return array
     * @throws Exception
     */
    public function submitAnswer(OnlineExamStudentAnswer $studentAnswer, array $answerData): array
    {
        try {
            return DB::transaction(function () use ($studentAnswer, $answerData) {
                // 1. Validate answer format
                $this->validateAnswerFormat($studentAnswer, $answerData);

                // 2. Mark the answer
                $markingResult = $this->markAnswer($studentAnswer, $answerData);

                // 3. Calculate time taken
                $timeTaken = $this->calculateTimeTaken($studentAnswer);

                // 4. Update student answer record
                $this->updateStudentAnswer($studentAnswer, $answerData, $markingResult, $timeTaken);

                // 5. Update exam score and percentage
                $this->updateExamScore($studentAnswer->onlinePassedExam);

                // 6. Invalidate relevant caches
                $this->invalidateCache($studentAnswer);

                // 7. Format response based on exam settings
                return $this->formatResponse($studentAnswer, $markingResult);
            });
        } catch (Exception $e) {
            Log::error('Failed to submit answer', [
                'student_answer_id' => $studentAnswer->id,
                'user_id' => $studentAnswer->user_id,
                'question_id' => $studentAnswer->question_id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            throw $e;
        }
    }

    /**
     * Validate the answer format using the appropriate validator.
     *
     * @param OnlineExamStudentAnswer $studentAnswer
     * @param array $answerData
     * @throws Exception
     */
    protected function validateAnswerFormat(OnlineExamStudentAnswer $studentAnswer, array $answerData): void
    {
        $questionType = $studentAnswer->question->type;
        
        try {
            AnswerValidatorFactory::validateAnswer($questionType, $answerData);
        } catch (Exception $e) {
            Log::warning('Answer validation failed', [
                'student_answer_id' => $studentAnswer->id,
                'question_type' => $questionType,
                'answer_data' => $answerData,
                'error' => $e->getMessage()
            ]);
            
            throw new Exception(__('examination.api.submit_answer.validation_failed') . ': ' . $e->getMessage());
        }
    }

    /**
     * Mark the answer using the appropriate marker.
     *
     * @param OnlineExamStudentAnswer $studentAnswer
     * @param array $answerData
     * @return array
     * @throws Exception
     */
    protected function markAnswer(OnlineExamStudentAnswer $studentAnswer, array $answerData): array
    {
        try {
            return AnswerMarkerFactory::markAnswer(
                $studentAnswer->question,
                $answerData,
                $studentAnswer->max_question_mark
            );
        } catch (Exception $e) {
            Log::error('Answer marking failed', [
                'student_answer_id' => $studentAnswer->id,
                'question_type' => $studentAnswer->question->type,
                'error' => $e->getMessage()
            ]);
            
            throw new Exception(__('examination.api.submit_answer.marking_failed') . ': ' . $e->getMessage());
        }
    }

    /**
     * Calculate time taken to answer this question.
     *
     * @param OnlineExamStudentAnswer $studentAnswer
     * @return int Time in seconds
     */
    protected function calculateTimeTaken(OnlineExamStudentAnswer $studentAnswer): int
    {
        $now = now();
        $passedExam = $studentAnswer->onlinePassedExam;
        
        // Get the last answered question for this exam session
        $lastAnsweredQuestion = OnlineExamStudentAnswer::where('online_passed_exam_id', $passedExam->id)
            ->where('id', '!=', $studentAnswer->id)
            ->whereNotNull('answer')
            ->orderBy('updated_at', 'desc')
            ->first();

        if ($lastAnsweredQuestion) {
            // Calculate time since last answered question
            $timeTaken = $now->diffInSeconds($lastAnsweredQuestion->updated_at);
        } else {
            // This is the first question, calculate time since exam started
            $timeTaken = $now->diffInSeconds($passedExam->start_at);
        }

        // Ensure reasonable bounds (between 1 second and 1 hour)
        return max(1, min(3600, $timeTaken));
    }

    /**
     * Update the student answer record with submission data.
     *
     * @param OnlineExamStudentAnswer $studentAnswer
     * @param array $answerData
     * @param array $markingResult
     * @param int $timeTaken
     */
    protected function updateStudentAnswer(
        OnlineExamStudentAnswer $studentAnswer,
        array $answerData,
        array $markingResult,
        int $timeTaken
    ): void {
        $studentAnswer->update([
            'answer' => $answerData,
            'is_correct' => $markingResult['is_correct'],
            'time_taken_to_answer' => $timeTaken,
            'student_awarded_mark' => $markingResult['awarded_mark'],
        ]);

        Log::info('Student answer updated successfully', [
            'student_answer_id' => $studentAnswer->id,
            'is_correct' => $markingResult['is_correct'],
            'awarded_mark' => $markingResult['awarded_mark'],
            'time_taken' => $timeTaken
        ]);
    }

    /**
     * Update the exam score and percentage.
     *
     * @param OnlinePassedExam $passedExam
     */
    protected function updateExamScore(OnlinePassedExam $passedExam): void
    {
        // Calculate total awarded marks and total possible marks
        $studentAnswers = $passedExam->onlineExamStudentAnswers()
            ->whereNotNull('answer')
            ->get();

        $totalAwardedMarks = $studentAnswers->sum('student_awarded_mark');
        $totalPossibleMarks = $passedExam->onlineExamStudentAnswers()->sum('max_question_mark');

        // Calculate percentage
        $percentage = $totalPossibleMarks > 0 ? ($totalAwardedMarks / $totalPossibleMarks) * 100 : 0;

        // Update the passed exam record
        $passedExam->update([
            'student_percentage' => round($percentage, 2),
        ]);

        Log::info('Exam score updated', [
            'passed_exam_id' => $passedExam->id,
            'total_awarded' => $totalAwardedMarks,
            'total_possible' => $totalPossibleMarks,
            'percentage' => $percentage
        ]);
    }

    /**
     * Invalidate relevant cache entries.
     *
     * @param OnlineExamStudentAnswer $studentAnswer
     */
    protected function invalidateCache(OnlineExamStudentAnswer $studentAnswer): void
    {
        $passedExam = $studentAnswer->onlinePassedExam;
        
        try {
            // Invalidate continue mode cache since answer state has changed
            $this->questionCacheService->invalidateExamCache(
                $passedExam->online_exam_id,
                $passedExam->user_id,
                'continue'
            );

            Log::debug('Cache invalidated for exam session', [
                'exam_id' => $passedExam->online_exam_id,
                'user_id' => $passedExam->user_id
            ]);
        } catch (Exception $e) {
            Log::warning('Failed to invalidate cache', [
                'exam_id' => $passedExam->online_exam_id,
                'user_id' => $passedExam->user_id,
                'error' => $e->getMessage()
            ]);
            // Don't throw exception for cache invalidation failures
        }
    }

    /**
     * Format the response based on exam settings.
     *
     * @param OnlineExamStudentAnswer $studentAnswer
     * @param array $markingResult
     * @return array
     */
    protected function formatResponse(OnlineExamStudentAnswer $studentAnswer, array $markingResult): array
    {
        $exam = $studentAnswer->onlinePassedExam->onlineExam;
        
        $response = [
            'success' => true,
            'question_id' => $studentAnswer->question_id,
            'is_correct' => $markingResult['is_correct'],
            'awarded_mark' => $markingResult['awarded_mark'],
            'max_mark' => $studentAnswer->max_question_mark,
            'time_taken' => $studentAnswer->time_taken_to_answer,
        ];

        // Add feedback if exam allows showing correct answers directly
        if ($exam->show_correct_answers_directly) {
            $response['feedback'] = $markingResult['feedback'];
            
            // Add additional marking details based on question type
            if (isset($markingResult['selected_choice'])) {
                $response['selected_choice'] = $markingResult['selected_choice'];
            }
            
            if (isset($markingResult['keywords_matched'])) {
                $response['keywords_analysis'] = [
                    'matched_keywords' => $markingResult['keywords_matched'],
                    'total_keywords' => $markingResult['total_keywords'],
                    'match_percentage' => $markingResult['match_percentage'],
                ];
            }
        }

        // Add exam progress information
        $totalAnswered = $studentAnswer->onlinePassedExam->onlineExamStudentAnswers()
            ->whereNotNull('answer')
            ->count();
        
        $totalQuestions = $studentAnswer->onlinePassedExam->onlineExamStudentAnswers()->count();
        
        $response['progress'] = [
            'answered' => $totalAnswered,
            'total' => $totalQuestions,
            'percentage' => $totalQuestions > 0 ? round(($totalAnswered / $totalQuestions) * 100, 1) : 0,
        ];

        return $response;
    }
}
