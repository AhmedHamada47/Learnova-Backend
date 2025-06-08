<?php

namespace App\Services\Tenant\Examination;

use App\Models\Tenant\Examination\OnlineExam;
use App\Models\Tenant\Examination\OnlinePassedExam;
use App\Repositories\Tenant\EducationSemesterRepository;
use Illuminate\Support\Facades\Auth;

class ExamProgressService
{
    private $educationSemesterRepository;

    public function __construct(EducationSemesterRepository $educationSemesterRepository)
    {
        $this->educationSemesterRepository = $educationSemesterRepository;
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

        // If exam is in progress, return 'continue'
        if ($this->isInProgress($latestPassedExam)) {
            return 'continue';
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
        
        // If no duration set, check if finished flag is set
        if (!$onlineExam->duration_in_seconds) {
            return !$passedExam->is_finished;
        }
        
        // If explicitly marked as finished, it's not in progress
        if ($passedExam->is_finished) {
            return false;
        }
        
        // Check if the time has expired
        $timePassed = now()->diffInSeconds($passedExam->start_at);
        return $timePassed < $onlineExam->duration_in_seconds;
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
     * Determine the status for a completed exam.
     *
     * @param OnlineExam $exam
     * @param OnlinePassedExam $latestExam
     * @return string|null
     */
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
}
