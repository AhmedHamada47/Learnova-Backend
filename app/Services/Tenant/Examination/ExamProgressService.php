<?php

namespace App\Services\Tenant\Examination;

use App\Models\Tenant\Examination\OnlineExam;
use App\Models\Tenant\Examination\OnlinePassedExam;
use App\Models\Tenant\Examination\OnlineExamStudentAnswer;
use App\Models\Tenant\Examination\ExamItem;
use App\Repositories\Tenant\EducationSemesterRepository;
use App\Services\Tenant\Examination\QuestionGenerationService;
use App\Services\Tenant\Examination\QuestionCacheService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;
use Carbon\Carbon;

class ExamProgressService
{
    private $educationSemesterRepository;
    private $questionGenerationService;
    private $questionCacheService;

    public function __construct(
        EducationSemesterRepository $educationSemesterRepository,
        QuestionGenerationService $questionGenerationService,
        QuestionCacheService $questionCacheService
    ) {
        $this->educationSemesterRepository = $educationSemesterRepository;
        $this->questionGenerationService = $questionGenerationService;
        $this->questionCacheService = $questionCacheService;
    }

    /**
     * Get the exam status.
     *
     * @param OnlineExam $exam
     * @return string|null
     */
    public function getExamStatus(OnlineExam $exam): ?string
    {
        // If exam is not published, return unavailable
        if (!$exam->is_published) {
            return 'unavailable';
        }

        // Check if exam is within the valid time range
        $now = now();
        if (($exam->start_at && $now->lt($exam->start_at)) ||
            ($exam->end_at && $now->gt($exam->end_at))) {
            return 'unavailable';
        }

        $latestPassedExam = $this->getLatestPassedExam($exam);

        // If no previous attempts, return 'start'
        if (!$latestPassedExam) {
            return 'start';
        }

        // Check if exam is in progress (this now includes time expiration check)
        if ($this->isInProgress($latestPassedExam)) {
            return 'continue';
        }

        // If exam is not in progress, check if it's because time expired
        if (!$latestPassedExam->is_finished && $exam->duration_in_seconds) {
            $remainingDuration = $this->getRemainingDuration($exam, $latestPassedExam);
            
            if ($remainingDuration !== null && $remainingDuration <= 0) {
                // Time has expired - auto-finish the exam
                $this->autoFinishExpiredExam($latestPassedExam);
                
                Log::info('Auto-finished expired exam', [
                    'exam_id' => $exam->id,
                    'passed_exam_id' => $latestPassedExam->id,
                    'user_id' => Auth::id(),
                    'remaining_duration' => $remainingDuration
                ]);
            }
        }

        // For completed exams, determine status
        return $this->determineCompletedStatus($exam, $latestPassedExam);
    }

    /**
     * Check if an exam is in progress.
     *
     * @param OnlinePassedExam $passedExam
     * @return bool
     */
    private function isInProgress(OnlinePassedExam $passedExam): bool
    {
        $onlineExam = $passedExam->onlineExam;

        // If explicitly marked as finished, it's not in progress
        if ($passedExam->is_finished) {
            return false;
        }

        // If no duration set, only check if finished flag is set
        if (!$onlineExam->duration_in_seconds) {
            return true; // Unlimited time exam is in progress if not finished
        }

        // Check if the time has expired using the same calculation as getRemainingDuration
        $remainingDuration = $this->getRemainingDuration($onlineExam, $passedExam);
        
        // If we can't calculate remaining time or it's null (unlimited), consider it in progress
        if ($remainingDuration === null) {
            return true;
        }
        
        // Exam is in progress if there's still time remaining
        $isInProgress = $remainingDuration > 0;
        
        Log::debug('Exam progress check', [
            'exam_id' => $onlineExam->id,
            'passed_exam_id' => $passedExam->id,
            'user_id' => Auth::id(),
            'remaining_duration' => $remainingDuration,
            'is_in_progress' => $isInProgress,
            'is_finished' => $passedExam->is_finished
        ]);
        
        return $isInProgress;
    }

    /**
     * Get the latest passed exam for the current user.
     *
     * @param OnlineExam $exam
     * @return OnlinePassedExam|null
     */
    private function getLatestPassedExam(OnlineExam $exam): ?OnlinePassedExam
    {
        $semester = $this->educationSemesterRepository->getActive();

        return OnlinePassedExam::where([
            'user_id' => Auth::id(),
            'online_exam_id' => $exam->id,
            'semester_id' => $semester->id,
        ])->latest('id')->first();
    }

    /**
     * Calculate remaining exam duration based on elapsed time.
     *
     * @param OnlineExam $exam
     * @param OnlinePassedExam $passedExam
     * @return int|null Returns remaining seconds, 0 if expired, or null if no duration limit
     */
    public function getRemainingDuration(OnlineExam $exam, OnlinePassedExam $passedExam): ?int
    {
        try {
            // If exam has no duration limit, return null
            if (!$exam->duration_in_seconds) {
                Log::debug('Exam has no duration limit', [
                    'exam_id' => $exam->id,
                    'user_id' => Auth::id()
                ]);
                return null;
            }

            // If no start time recorded, return full duration
            if (!$passedExam->start_at) {
                Log::warning('No start time recorded for exam session', [
                    'exam_id' => $exam->id,
                    'passed_exam_id' => $passedExam->id,
                    'user_id' => Auth::id()
                ]);
                return $exam->duration_in_seconds;
            }

            $currentTime = Carbon::now();
            $startTime = Carbon::parse($passedExam->start_at);

            // Debug: Log raw timestamps before calculation
            Log::debug('Raw timestamp debug', [
                'exam_id' => $exam->id,
                'start_at_raw' => $passedExam->start_at,
                'start_timestamp' => $startTime->timestamp,
                'current_timestamp' => $currentTime->timestamp,
                'timestamp_diff' => $currentTime->timestamp - $startTime->timestamp
            ]);

            // Calculate elapsed time since exam started
            // Method 1: Using timestamp difference (most reliable)
            $elapsedSeconds = $currentTime->timestamp - $startTime->timestamp;
            
            // Ensure elapsed time is not negative (shouldn't happen in normal flow)
            if ($elapsedSeconds < 0) {
                Log::warning('Negative elapsed time detected', [
                    'exam_id' => $exam->id,
                    'start_time' => $startTime->format('Y-m-d H:i:s'),
                    'current_time' => $currentTime->format('Y-m-d H:i:s'),
                    'elapsed_seconds' => $elapsedSeconds
                ]);
                $elapsedSeconds = 0;
            }

            // Calculate remaining time
            $remainingSeconds = $exam->duration_in_seconds - $elapsedSeconds;

            // Ensure non-negative result
            $remainingSeconds = max(0, $remainingSeconds);

            Log::debug('Duration calculation completed', [
                'exam_id' => $exam->id,
                'passed_exam_id' => $passedExam->id,
                'user_id' => Auth::id(),
                'start_time' => $startTime->format('Y-m-d H:i:s'),
                'current_time' => $currentTime->format('Y-m-d H:i:s'),
                'start_timestamp' => $startTime->timestamp,
                'current_timestamp' => $currentTime->timestamp,
                'elapsed_seconds' => $elapsedSeconds,
                'total_duration' => $exam->duration_in_seconds,
                'remaining_seconds' => $remainingSeconds,
                'time_expired' => $remainingSeconds === 0,
                'calculation_method' => 'timestamp_subtraction'
            ]);

            if ($remainingSeconds === 0) {
                Log::info('Exam time has expired', [
                    'exam_id' => $exam->id,
                    'passed_exam_id' => $passedExam->id,
                    'user_id' => Auth::id(),
                    'elapsed_seconds' => $elapsedSeconds,
                    'total_duration' => $exam->duration_in_seconds
                ]);
            }

            return $remainingSeconds;

        } catch (Exception $e) {
            Log::error('Error calculating remaining duration', [
                'exam_id' => $exam->id,
                'passed_exam_id' => $passedExam->id,
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // Return original duration as fallback
            return $exam->duration_in_seconds;
        }
    }

    /**
     * Automatically finish an expired exam.
     *
     * @param OnlinePassedExam $passedExam
     * @return void
     */
    private function autoFinishExpiredExam(OnlinePassedExam $passedExam): void
    {
        try {
            // Calculate final percentage based on answered questions
            $studentAnswers = $passedExam->onlineExamStudentAnswers;
            $totalPossibleMarks = $studentAnswers->sum('max_question_mark');
            $totalAwardedMarks = $studentAnswers->sum('student_awarded_mark');
            $finalPercentage = $totalPossibleMarks > 0 ? ($totalAwardedMarks / $totalPossibleMarks) * 100 : 0;

            // Update the passed exam to mark it as finished
            $passedExam->update([
                'is_finished' => true,
                'end_at' => Carbon::now(),
                'student_percentage' => round($finalPercentage, 2),
            ]);

            Log::info('Exam auto-finished due to time expiration', [
                'passed_exam_id' => $passedExam->id,
                'user_id' => $passedExam->user_id,
                'exam_id' => $passedExam->online_exam_id,
                'final_percentage' => round($finalPercentage, 2),
                'total_possible_marks' => $totalPossibleMarks,
                'total_awarded_marks' => $totalAwardedMarks
            ]);
            
        } catch (Exception $e) {
            Log::error('Failed to auto-finish expired exam', [
                'passed_exam_id' => $passedExam->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    private function determineCompletedStatus(OnlineExam $exam, OnlinePassedExam $latestExam): ?string
    {
        $passedMinPercentage = $latestExam->student_percentage >= $exam->min_percentage;

        // Can review answers if the option is enabled and answers are available
        $canShowAnswers = $exam->show_student_answers_after_finish && $latestExam->is_answers_available;

        // Check if user has chances left
        $hasChancesLeft = $exam->allowed_chances === null ||
                          $latestExam->current_student_chance < $exam->allowed_chances;

        // If failed and has chances left, can retry
        if (!$passedMinPercentage && $hasChancesLeft) {
            return 'retry';
        }

        // If can show answers, can review
        if ($canShowAnswers) {
            return 'revision';
        }

        // No action available
        return 'none';
    }

    /**
     * Get action preferences for UI display.
     *
     * @return array
     */
    public function getActionPreferences(): array
    {
        return [
            'start' => [
                'show' => true,
                'button_text' => __('messages.start_button'),
                'button_color' => 'primary',
                'description' => __('messages.start_description'),
                'disabled' => false,
            ],
            'continue' => [
                'show' => true,
                'button_text' => __('messages.continue_button'),
                'button_color' => 'warning',
                'description' => __('messages.continue_description'),
                'disabled' => false,
            ],
            'retry' => [
                'show' => true,
                'button_text' => __('messages.retry_button'),
                'button_color' => 'danger',
                'description' => __('messages.retry_description'),
                'disabled' => false,
            ],
            'revision' => [
                'show' => true,
                'button_text' => __('messages.revision_button'),
                'button_color' => 'info',
                'description' => __('messages.revision_description'),
                'disabled' => false,
            ],
            'unavailable' => [
                'show' => true,
                'button_text' => __('messages.unavailable_button'),
                'button_color' => 'secondary',
                'description' => __('messages.unavailable_description'),
                'disabled' => true,
            ],
            'none' => [
                'show' => false,
                'button_text' => '',
                'button_color' => 'secondary',
                'description' => __('messages.null_description'),
                'disabled' => true,
            ]
        ];
    }

    /**
     * Generate questions for exam based on the current status.
     * Enhanced with Redis caching for improved performance.
     *
     * @param OnlineExam $exam
     * @param string $status The exam status (start, retry, continue, revision)
     * @return array
     * @throws Exception
     */
    public function generateQuestionsForExam(OnlineExam $exam, string $status): array
    {
        try {
            $userId = Auth::id();

            // Try to get cached questions first
            $cachedQuestions = $this->questionCacheService->getCachedQuestions($exam->id, $userId, $status);

            if ($cachedQuestions && $this->isCacheValid($cachedQuestions, $status)) {
                Log::info('Using cached questions for exam', [
                    'exam_id' => $exam->id,
                    'user_id' => $userId,
                    'status' => $status
                ]);

                return $cachedQuestions;
            }

            // Generate fresh questions
            $questionData = $this->generateFreshQuestions($exam, $status);

            // Cache the results (except for 'continue' status which changes frequently)
            if (in_array($status, ['start', 'retry', 'revision'])) {
                $ttl = $status === 'revision' ? 7200 : 3600; // 2 hours for revision, 1 hour for others
                $this->questionCacheService->cacheQuestions($exam->id, $userId, $status, $questionData, $ttl);
            }

            return $questionData;

        } catch (Exception $e) {
            Log::error('Failed to generate questions for exam', [
                'exam_id' => $exam->id,
                'status' => $status,
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Check if cached data is still valid.
     *
     * @param array $cachedData
     * @param string $status
     * @return bool
     */
    private function isCacheValid(array $cachedData, string $status): bool
    {
        // For continue mode, check if we have student answers
        if ($status === 'continue' && empty($cachedData['student_answer_ids'])) {
            return false;
        }

        // Check cache version
        if (!isset($cachedData['cache_version']) || $cachedData['cache_version'] !== 'v1') {
            return false;
        }

        return true;
    }

    /**
     * Generate fresh questions without cache.
     *
     * @param OnlineExam $exam
     * @param string $status
     * @return array
     * @throws Exception
     */
    private function generateFreshQuestions(OnlineExam $exam, string $status): array
    {
        switch ($status) {
            case 'start':
            case 'retry':
                return $this->generateQuestionsForNewAttempt($exam);

            case 'continue':
                return $this->generateQuestionsForContinue($exam);

            case 'revision':
                return $this->generateQuestionsForRevision($exam);

            default:
                throw new Exception("Invalid exam status for question generation: {$status}");
        }
    }

    /**
     * Generate questions for a new exam attempt (start/retry).
     * Optimized with eager loading to prevent N+1 queries.
     *
     * @param OnlineExam $exam
     * @return array
     * @throws Exception
     */
    private function generateQuestionsForNewAttempt(OnlineExam $exam): array
    {
        // Get exam items with different eager loading strategies for different linkable types
        $examItems = ExamItem::with('linkable')
            ->where('examable_type', get_class($exam))
            ->where('examable_id', $exam->id)
            ->orderBy('order')
            ->get();

        if ($examItems->isEmpty()) {
            throw new Exception("No exam items found for exam ID: {$exam->id}");
        }

        // Load specific relationships based on linkable type
        foreach ($examItems as $examItem) {
            if ($examItem->linkable_type === 'App\\Models\\Tenant\\Examination\\StaticQuestion') {
                $examItem->linkable->load([
                    'question.choices' => function ($choiceQuery) {
                        $choiceQuery->orderBy('order');
                    },
                    'question.courseIdea'
                ]);
            } elseif ($examItem->linkable_type === 'App\\Models\\Tenant\\Examination\\RandomQuestionsGroup') {
                $examItem->linkable->load('courseIdea');
            }
        }

        // Generate questions from exam items
        $result = $this->questionGenerationService->generateFromExamItems($examItems);

        // Add student answer placeholders
        $questions = $this->addStudentAnswerPlaceholders($result['questions']);

        return [
            'questions' => $questions,
            'question_mark_pairs' => $result['question_mark_pairs'],
            'total_marks' => 0, // No marks achieved yet for new attempts
            'max_possible_marks' => $result['total_marks'], // Total possible marks
            'student_answer_ids' => [], // Will be filled after creating student session
        ];
    }

    /**
     * Generate questions for continue mode.
     * Optimized with eager loading to prevent N+1 queries.
     *
     * @param OnlineExam $exam
     * @return array
     * @throws Exception
     */
    private function generateQuestionsForContinue(OnlineExam $exam): array
    {
        $latestPassedExam = $this->getLatestPassedExam($exam);

        if (!$latestPassedExam) {
            throw new Exception("No existing exam session found for continue mode");
        }

        // Get existing student answers with optimized eager loading
        $studentAnswers = OnlineExamStudentAnswer::with([
            'question:id,name,text,type,hardness',
            'question.choices' => function($query) {
                $query->select('id', 'question_id', 'text', 'is_correct', 'order')
                      ->orderBy('order');
            },
            'question.courseIdea:id,name,course_id'
        ])
        ->where('online_passed_exam_id', $latestPassedExam->id)
        ->orderBy('id')
        ->get();

        if ($studentAnswers->isEmpty()) {
            throw new Exception("No student answers found for existing exam session");
        }

        // Extract question IDs and marks efficiently
        $questionIds = $studentAnswers->pluck('question_id')->toArray();
        $questionMarkPairs = $studentAnswers->map(function ($answer) {
            return [$answer->question_id, $answer->max_question_mark];
        })->toArray();

        // Generate questions for continue mode using pre-loaded data
        $result = $this->questionGenerationService->getQuestionsForContinueMode($questionIds);

        // Merge with existing student answers using efficient keyBy lookup
        $questions = $this->mergeQuestionsWithStudentAnswers($result['questions'], $studentAnswers);

        return [
            'questions' => $questions,
            'question_mark_pairs' => $questionMarkPairs,
            'total_marks' => $studentAnswers->sum('student_awarded_mark'), // Current achieved marks
            'max_possible_marks' => $studentAnswers->sum('max_question_mark'), // Total possible marks
            'student_answer_ids' => $studentAnswers->pluck('id')->toArray(),
        ];
    }

    /**
     * Generate questions for revision mode.
     * Optimized with eager loading to prevent N+1 queries.
     *
     * @param OnlineExam $exam
     * @return array
     * @throws Exception
     */
    private function generateQuestionsForRevision(OnlineExam $exam): array
    {
        $latestPassedExam = $this->getLatestPassedExam($exam);

        if (!$latestPassedExam) {
            throw new Exception("No existing exam session found for revision mode");
        }

        // Get existing student answers with comprehensive eager loading
        $studentAnswers = OnlineExamStudentAnswer::with([
            'question:id,name,text,type,hardness,explanation_text',
            'question.choices' => function($query) {
                $query->select('id', 'question_id', 'text', 'is_correct', 'order')
                      ->orderBy('order');
            },
            'question.courseIdea:id,name,course_id'
        ])
        ->where('online_passed_exam_id', $latestPassedExam->id)
        ->orderBy('id')
        ->get();

        if ($studentAnswers->isEmpty()) {
            throw new Exception("No student answers found for revision");
        }

        // Extract question IDs efficiently
        $questionIds = $studentAnswers->pluck('question_id')->toArray();

        // Determine what to show based on exam settings
        $showCorrectAnswers = $exam->show_correct_answers_after_finish;
        $showExplanation = $exam->show_explanation;

        // Generate questions for revision mode using pre-loaded data
        $result = $this->questionGenerationService->getQuestionsForRevisionMode(
            $questionIds,
            $showCorrectAnswers,
            $showExplanation
        );

        // Merge with student answers and add correctness info using efficient lookup
        $questions = $this->mergeQuestionsWithStudentAnswersForRevision(
            $result['questions'],
            $studentAnswers,
            $showCorrectAnswers
        );

        return [
            'questions' => $questions,
            'question_mark_pairs' => $studentAnswers->map(function ($answer) {
                return [$answer->question_id, $answer->max_question_mark];
            })->toArray(),
            'total_marks' => $studentAnswers->sum('student_awarded_mark'), // Current achieved marks
            'max_possible_marks' => $studentAnswers->sum('max_question_mark'), // Total possible marks
            'student_answer_ids' => $studentAnswers->pluck('id')->toArray(),
        ];
    }

    /**
     * Create a student exam session for start/retry attempts.
     *
     * @param OnlineExam $exam
     * @param array $questionMarkPairs Array of [question_id, mark] pairs
     * @return OnlinePassedExam
     * @throws Exception
     */
    public function createStudentExamSession(OnlineExam $exam, array $questionMarkPairs): OnlinePassedExam
    {
        try {
            return DB::transaction(function () use ($exam, $questionMarkPairs) {
                $semester = $this->educationSemesterRepository->getActive();
                $userId = Auth::id();

                // Determine current attempt number
                $currentAttempt = $this->getCurrentAttemptNumber($exam);

                // Calculate total marks
                $totalMarks = array_sum(array_column($questionMarkPairs, 1));

                // Create the online passed exam record
                $onlinePassedExam = OnlinePassedExam::create([
                    'user_id' => $userId,
                    'online_exam_id' => $exam->id,
                    'semester_id' => $semester->id,
                    'current_student_chance' => $currentAttempt,
                    'student_total_chance' => $exam->allowed_chances ?? 999,
                    'student_percentage' => 0,
                    'is_finished' => false,
                    'is_answers_available' => true,
                    'start_at' => now(),
                    'end_at' => null,
                ]);

                // Create student answer records for each question
                $studentAnswerData = [];
                foreach ($questionMarkPairs as [$questionId, $mark]) {
                    $studentAnswerData[] = [
                        'user_id' => $userId,
                        'question_id' => $questionId,
                        'online_passed_exam_id' => $onlinePassedExam->id,
                        'answer' => null,
                        'is_correct' => false,
                        'time_taken_to_answer' => null,
                        'student_awarded_mark' => null,
                        'max_question_mark' => $mark,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                // Bulk insert student answers
                OnlineExamStudentAnswer::insert($studentAnswerData);

                Log::info('Student exam session created successfully', [
                    'exam_id' => $exam->id,
                    'user_id' => $userId,
                    'passed_exam_id' => $onlinePassedExam->id,
                    'total_questions' => count($questionMarkPairs),
                    'total_marks' => $totalMarks,
                ]);

                return $onlinePassedExam;
            });
        } catch (Exception $e) {
            Log::error('Failed to create student exam session', [
                'exam_id' => $exam->id,
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);
            throw new Exception("Failed to create exam session: " . $e->getMessage());
        }
    }

    /**
     * Get the current attempt number for the user.
     *
     * @param OnlineExam $exam
     * @return int
     */
    private function getCurrentAttemptNumber(OnlineExam $exam): int
    {
        $semester = $this->educationSemesterRepository->getActive();

        $maxAttempt = OnlinePassedExam::where([
            'user_id' => Auth::id(),
            'online_exam_id' => $exam->id,
            'semester_id' => $semester->id,
        ])->max('current_student_chance');

        return ($maxAttempt ?? 0) + 1;
    }

    /**
     * Add student answer placeholders to questions.
     * Enhanced to include student_answer_id field.
     *
     * @param array $questions
     * @return array
     */
    private function addStudentAnswerPlaceholders(array $questions): array
    {
        return array_map(function ($question) {
            $question['student_answer_id'] = null;
            $question['student_answer'] = [
                'answer' => null,
                'is_correct' => null,
                'time_taken_to_answer' => null,
                'student_awarded_mark' => null,
            ];
            return $question;
        }, $questions);
    }

    /**
     * Merge questions with existing student answers for continue mode.
     * Enhanced to include student_answer_id within each question object.
     *
     * @param array $questions
     * @param $studentAnswers
     * @return array
     */
    private function mergeQuestionsWithStudentAnswers(array $questions, $studentAnswers): array
    {
        $answersById = $studentAnswers->keyBy('question_id');

        return array_map(function ($question) use ($answersById) {
            $studentAnswer = $answersById->get($question['id']);

            $question['student_answer_id'] = $studentAnswer?->id;
            $question['student_answer'] = [
                'answer' => $studentAnswer?->answer,
                'is_correct' => null, // Don't show correctness during continue
                'time_taken_to_answer' => $studentAnswer?->time_taken_to_answer,
                'student_awarded_mark' => $studentAnswer?->student_awarded_mark,
            ];

            return $question;
        }, $questions);
    }

    /**
     * Merge questions with student answers for revision mode.
     * Enhanced to include student_answer_id within each question object.
     *
     * @param array $questions
     * @param $studentAnswers
     * @param bool $showCorrectAnswers
     * @return array
     */
    private function mergeQuestionsWithStudentAnswersForRevision(
        array $questions,
        $studentAnswers,
        bool $showCorrectAnswers
    ): array {
        $answersById = $studentAnswers->keyBy('question_id');

        return array_map(function ($question) use ($answersById, $showCorrectAnswers) {
            $studentAnswer = $answersById->get($question['id']);

            $question['student_answer_id'] = $studentAnswer?->id;
            $question['student_answer'] = [
                'answer' => $studentAnswer?->answer,
                'is_correct' => $showCorrectAnswers ? $studentAnswer?->is_correct : null,
                'time_taken_to_answer' => $studentAnswer?->time_taken_to_answer,
                'student_awarded_mark' => $studentAnswer?->student_awarded_mark,
            ];

            return $question;
        }, $questions);
    }
}
