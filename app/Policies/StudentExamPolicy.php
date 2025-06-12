<?php

namespace App\Policies;

use App\Enums\UserType;
use App\Models\Tenant\Examination\OnlineExam;
use App\Models\Tenant\Examination\OnlinePassedExam;
use App\Models\Tenant\Users\User;
use App\Repositories\Tenant\EducationSemesterRepository;
use Illuminate\Auth\Access\HandlesAuthorization;

class StudentExamPolicy
{
    use HandlesAuthorization;

    protected $educationSemesterRepository;

    public function __construct(EducationSemesterRepository $educationSemesterRepository)
    {
        $this->educationSemesterRepository = $educationSemesterRepository;
    }

    /**
     * Determine whether the user can take the exam.
     *
     * @param User $user
     * @param OnlineExam $exam
     * @return bool
     */
    public function takeExam(User $user, OnlineExam $exam): bool
    {
//        // Only students can take exams through the API
//        if ($user->type !== UserType::STUDENT->value) {
//            return false;
//        }
//
//        // Exam must be published
//        if (!$exam->is_published) {
//            return false;
//        }
//
//        // Check time restrictions
//        $now = now();
//
//        // If exam has start time and it hasn't started yet
//        if ($exam->start_at && $now->lt($exam->start_at)) {
//            return false;
//        }
//
//        // If exam has end time and it has already ended
//        if ($exam->end_at && $now->gt($exam->end_at)) {
//            return false;
//        }
//
//        // Check if student has chances left
//        if (!$this->hasChancesLeft($user, $exam)) {
//            return false;
//        }
//
//        // Additional checks can be added here:
//        // - Course enrollment verification
//        // - Prerequisites completion
//        // - Payment status
//        // - Academic standing

        return true;
    }

    /**
     * Determine whether the user can access exam questions.
     *
     * @param User $user
     * @param OnlineExam $exam
     * @return bool
     */
    public function accessQuestions(User $user, OnlineExam $exam): bool
    {
//        // Must be able to take the exam first
//        if (!$this->takeExam($user, $exam)) {
//            return false;
//        }
//
//        // For questions access, we also need to check if there's an active session
//        // or if the user is allowed to start a new one
//        $latestAttempt = $this->getLatestAttempt($user, $exam);
//
//        if ($latestAttempt) {
//            // If there's an active session, allow access
//            if (!$latestAttempt->is_finished) {
//                return true;
//            }
//
//            // If finished but can retry, allow access
//            if ($this->canRetry($user, $exam, $latestAttempt)) {
//                return true;
//            }
//
//            // If finished and can review answers, allow access
//            if ($this->canViewAnswers($user, $latestAttempt)) {
//                return true;
//            }
//
//            return false;
//        }

        // No previous attempts, allow if can take exam
        return true;
    }

    /**
     * Determine whether the user can view exam answers.
     *
     * @param User $user
     * @param OnlinePassedExam $passedExam
     * @return bool
     */
    public function viewAnswers(User $user, OnlinePassedExam $passedExam): bool
    {
        // User must own this exam attempt
        if ($passedExam->user_id !== $user->id) {
            return false;
        }

        // Only students can view their answers
//        if ($user->type !== UserType::STUDENT->value) {
//            return false;
//        }

        // Exam must be finished
        if (!$passedExam->is_finished) {
            return false;
        }

        // Check if answers are available to the student
        if (!$passedExam->is_answers_available) {
            return false;
        }

        // Check exam-level answer visibility settings
        $exam = $passedExam->onlineExam;

        // If show_student_answers_after_finish is enabled, allow access
        if ($exam->show_student_answers_after_finish) {
            return true;
        }

        // Additional conditions can be added here:
        // - Minimum score requirement
        // - Time-based availability
        // - Payment status for premium features

        return false;
    }

    /**
     * Check if the user has chances left to take the exam.
     *
     * @param User $user
     * @param OnlineExam $exam
     * @return bool
     */
    private function hasChancesLeft(User $user, OnlineExam $exam): bool
    {
        // If exam has unlimited chances
        if ($exam->allowed_chances === null || $exam->allowed_chances === 0) {
            return true;
        }

        $semester = $this->educationSemesterRepository->getActive();

        $attemptCount = OnlinePassedExam::where([
            'user_id' => $user->id,
            'online_exam_id' => $exam->id,
            'semester_id' => $semester->id,
        ])->count();

        return $attemptCount < $exam->allowed_chances;
    }

    /**
     * Get the latest exam attempt for the user.
     *
     * @param User $user
     * @param OnlineExam $exam
     * @return OnlinePassedExam|null
     */
    private function getLatestAttempt(User $user, OnlineExam $exam): ?OnlinePassedExam
    {
        $semester = $this->educationSemesterRepository->getActive();

        return OnlinePassedExam::where([
            'user_id' => $user->id,
            'online_exam_id' => $exam->id,
            'semester_id' => $semester->id,
        ])->latest('id')->first();
    }

    /**
     * Check if the user can retry the exam.
     *
     * @param User $user
     * @param OnlineExam $exam
     * @param OnlinePassedExam $latestAttempt
     * @return bool
     */
    private function canRetry(User $user, OnlineExam $exam, OnlinePassedExam $latestAttempt): bool
    {
        // Must be finished
        if (!$latestAttempt->is_finished) {
            return false;
        }

        // Check if student passed the minimum percentage
        if ($latestAttempt->student_percentage >= $exam->min_percentage) {
            return false; // Already passed, no need to retry
        }

        // Check if has chances left
        return $this->hasChancesLeft($user, $exam);
    }

    /**
     * Check if the user can view answers for a specific attempt.
     *
     * @param User $user
     * @param OnlinePassedExam $passedExam
     * @return bool
     */
    private function canViewAnswers(User $user, OnlinePassedExam $passedExam): bool
    {
        return $this->viewAnswers($user, $passedExam);
    }

    /**
     * Determine if the user can continue an in-progress exam.
     *
     * @param User $user
     * @param OnlineExam $exam
     * @return bool
     */
    public function continueExam(User $user, OnlineExam $exam): bool
    {
        $latestAttempt = $this->getLatestAttempt($user, $exam);

        if (!$latestAttempt) {
            return false;
        }

        // Must not be finished
        if ($latestAttempt->is_finished) {
            return false;
        }

        // Check if exam is still within time limit
        if ($exam->duration_in_seconds > 0) {
            $timePassed = now()->diffInSeconds($latestAttempt->start_at);
            if ($timePassed >= $exam->duration_in_seconds) {
                return false;
            }
        }

        // Check if exam is still available
        $now = now();
        if ($exam->end_at && $now->gt($exam->end_at)) {
            return false;
        }

        return true;
    }

    /**
     * Determine if the user can start a new exam attempt.
     *
     * @param User $user
     * @param OnlineExam $exam
     * @return bool
     */
    public function startNewAttempt(User $user, OnlineExam $exam): bool
    {
        // Basic exam access check
        if (!$this->takeExam($user, $exam)) {
            return false;
        }

        // Check if there's an unfinished attempt
        $latestAttempt = $this->getLatestAttempt($user, $exam);
        if ($latestAttempt && !$latestAttempt->is_finished) {
            return false; // Must continue existing attempt
        }

        return true;
    }

    /**
     * Determine whether the user can submit an answer for a specific student answer.
     *
     * @param User $user
     * @param \App\Models\Tenant\Examination\OnlineExamStudentAnswer $studentAnswer
     * @return bool
     */
    public function submitAnswer(User $user, $studentAnswer): bool
    {
//        // User must own this student answer
        if ($studentAnswer->user_id !== $user->id) {
            return false;
        }

        // Only students can submit answers
//        if ($user->type !== UserType::STUDENT->value) {
//            return false;
//        }

        // Answer must not be already submitted
//        if ($studentAnswer->answer !== null) {
//            return false;
//        }

        // Get the associated exam session
        $passedExam = $studentAnswer->onlinePassedExam;
        if (!$passedExam) {
            return false;
        }

        // Exam session must not be finished
        if ($passedExam->is_finished) {
            return false;
        }

        // Get the exam
        $exam = $passedExam->onlineExam;
        if (!$exam) {
            return false;
        }

        // Exam must be published
        if (!$exam->is_published) {
            return false;
        }

        // Check time restrictions
        $now = now();

        // If exam has end time and it has already ended
        if ($exam->end_at && $now->gt($exam->end_at)) {
            return false;
        }

        // Check if exam session has exceeded duration
        if ($exam->duration_in_seconds > 0) {
            $timePassed = $now->diffInSeconds($passedExam->start_at);
            if ($timePassed >= $exam->duration_in_seconds) {
                return false;
            }
        }

        return true;
    }

    /**
     * Determine whether the user can finish an online passed exam.
     *
     * @param User $user
     * @param OnlinePassedExam $passedExam
     * @return bool
     */
    public function finishExam(User $user, OnlinePassedExam $passedExam): bool
    {
        // User must own this exam attempt
        if ($passedExam->user_id !== $user->id) {
            return false;
        }

        // Only students can finish their exams
//        if ($user->type !== UserType::STUDENT->value) {
//            return false;
//        }

        // Exam must not be already finished
        if ($passedExam->is_finished) {
            return false;
        }

        // Get the exam to check additional constraints
        $exam = $passedExam->onlineExam;
        if (!$exam) {
            return false;
        }

        // Exam must be published
        if (!$exam->is_published) {
            return false;
        }

        // Check time restrictions
        $now = now();

        // If exam has end time and it has already ended
        if ($exam->end_at && $now->gt($exam->end_at)) {
            return false;
        }

        return true;
    }
}
