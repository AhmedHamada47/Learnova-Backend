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
        $currentTime = Carbon::now();
        $passedExam = $studentAnswer->onlinePassedExam;

        // Get the most recently answered question for this exam session
        // Look for questions that have been actually answered (not just created)
        // Use created_at instead of updated_at to avoid timestamp ordering issues
        $lastAnsweredQuestion = OnlineExamStudentAnswer::where('online_passed_exam_id', $passedExam->id)
            ->where('id', '!=', $studentAnswer->id)
            ->whereNotNull('answer')
            ->whereRaw("answer::text != '[]'")
            ->whereRaw("answer::text != '{}'")
            ->whereRaw("answer::text != 'null'")
            ->whereRaw("answer::text != ''")
            ->orderBy('created_at', 'desc')
            ->first();

        if ($lastAnsweredQuestion) {
            // This is NOT the first question - calculate time since last answer
            // Use created_at as it's more reliable for chronological ordering
            $lastAnswerTime = Carbon::parse($lastAnsweredQuestion->created_at);
            $timeTaken = $currentTime->diffInSeconds($lastAnswerTime);
            $referenceTime = $lastAnswerTime;
            $isFirstQuestion = false;

            // If we get negative time, there's a timestamp issue - fall back to exam start
            if ($timeTaken < 0) {
                Log::warning('Negative time detected, falling back to exam start time', [
                    'student_answer_id' => $studentAnswer->id,
                    'current_time' => $currentTime->toDateTimeString(),
                    'last_question_created' => $lastAnswerTime->toDateTimeString(),
                    'negative_time' => $timeTaken
                ]);

                $examStartTime = Carbon::parse($passedExam->start_at);
                $timeTaken = $currentTime->diffInSeconds($examStartTime);
                $referenceTime = $examStartTime;
                $isFirstQuestion = true; // Treat as first question due to timestamp issue
            }

            // If the time difference is still 0 or very small, set a reasonable minimum
            if ($timeTaken <= 1) {
                // Get count of answered questions to determine a reasonable minimum
                $answeredCount = OnlineExamStudentAnswer::where('online_passed_exam_id', $passedExam->id)
                    ->whereNotNull('answer')
                    ->whereRaw("answer::text != '[]'")
                    ->whereRaw("answer::text != '{}'")
                    ->count();

                $timeTaken = max(2, $answeredCount + 1); // At least 2 seconds, progressive for later questions
            }
        } else {
            // This IS the first question - calculate time since exam started
            $examStartTime = Carbon::parse($passedExam->start_at);
            $timeTaken = $currentTime->diffInSeconds($examStartTime);
            $referenceTime = $examStartTime;
            $isFirstQuestion = true;

            // Handle negative time for first question (timezone/clock issues)
            if ($timeTaken < 0) {
                Log::warning('Negative time for first question, using default', [
                    'student_answer_id' => $studentAnswer->id,
                    'current_time' => $currentTime->toDateTimeString(),
                    'exam_start' => $examStartTime->toDateTimeString(),
                    'negative_time' => $timeTaken
                ]);
                $timeTaken = 10; // Default 10 seconds for first question
            }

            // For first question, ensure minimum reasonable time
            if ($timeTaken < 5) {
                $timeTaken = 5; // Minimum 5 seconds for first question (time to read and think)
            }
        }

        // Add detailed logging for debugging
        Log::info('Time calculation details', [
            'student_answer_id' => $studentAnswer->id,
            'user_id' => $studentAnswer->user_id,
            'question_id' => $studentAnswer->question_id,
            'online_passed_exam_id' => $passedExam->id,
            'current_time' => $currentTime->toDateTimeString(),
            'current_timestamp' => $currentTime->timestamp,
            'reference_time' => $referenceTime->toDateTimeString(),
            'reference_timestamp' => $referenceTime->timestamp,
            'is_first_question' => $isFirstQuestion,
            'calculated_time_seconds' => $timeTaken,
            'last_question_id' => $lastAnsweredQuestion?->question_id,
            'last_question_created' => $lastAnsweredQuestion?->created_at?->toDateTimeString(),
            'exam_start_time' => Carbon::parse($passedExam->start_at)->toDateTimeString(),
            'time_difference_raw' => $isFirstQuestion ?
                $currentTime->diffInSeconds(Carbon::parse($passedExam->start_at)) :
                ($lastAnsweredQuestion ? $currentTime->diffInSeconds(Carbon::parse($lastAnsweredQuestion->created_at)) : 0),
            'time_calculation_human_readable' => $isFirstQuestion
                ? $currentTime->diffForHumans(Carbon::parse($passedExam->start_at), true)
                : ($lastAnsweredQuestion ? $currentTime->diffForHumans(Carbon::parse($lastAnsweredQuestion->created_at), true) : 'N/A')
        ]);

        // Ensure positive time and cap at reasonable maximum (2 hours)
        $finalTime = max(1, min(7200, abs($timeTaken)));

        Log::info('Final time calculation', [
            'student_answer_id' => $studentAnswer->id,
            'raw_calculated_time' => $timeTaken,
            'final_time_used' => $finalTime,
            'final_time_human_readable' => Carbon::now()->subSeconds($finalTime)->diffForHumans(Carbon::now(), true),
            'was_adjusted' => $finalTime !== $timeTaken,
            'was_negative' => $timeTaken < 0
        ]);

        return $finalTime;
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
