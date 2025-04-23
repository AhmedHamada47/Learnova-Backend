<?php

namespace App\Policies;

use App\Models\Tenant\Users\User;
use App\Models\Tenant\Examination\Question;
use App\Services\Tenant\Education\CourseService;
use Illuminate\Auth\Access\HandlesAuthorization;

class QuestionPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any questions.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('questions.view');
    }

    /**
     * Determine whether the user can view the question.
     */
    public function view(User $user, Question $question): bool
    {
        // Allow if the user has permission AND (is the creator OR teaches the course)
        $hasPermission = $user->hasPermissionTo('questions.view');
        
        if (!$hasPermission) {
            return false;
        }

        // Check if user is the creator
        if ($user->id === $question->user_id) {
            return true;
        }

        // Check if user teaches the course
        if ($question->courseIdea && $question->courseIdea->course_id) {
            $teachingCourseIds = CourseService::getTeacherCurrentCoursesIDs($user->id);
            return in_array($question->courseIdea->course_id, $teachingCourseIds);
        }

        return false;
    }

    /**
     * Determine whether the user can create questions.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('questions.create');
    }

    /**
     * Determine whether the user can update the question.
     */
    public function update(User $user, Question $question): bool
    {
        // Allow if the user has permission AND (is the creator OR teaches the course)
        $hasPermission = $user->hasPermissionTo('questions.update');
        
        if (!$hasPermission) {
            return false;
        }

        // Check if user is the creator
        if ($user->id === $question->user_id) {
            return true;
        }

        // Check if user teaches the course
        if ($question->courseIdea && $question->courseIdea->course_id) {
            $teachingCourseIds = CourseService::getTeacherCurrentCoursesIDs($user->id);
            return in_array($question->courseIdea->course_id, $teachingCourseIds);
        }

        return false;
    }

    /**
     * Determine whether the user can delete the question.
     */
    public function delete(User $user, Question $question): bool
    {
        // Allow if the user has permission AND (is the creator OR teaches the course)
        $hasPermission = $user->hasPermissionTo('questions.delete');
        
        if (!$hasPermission) {
            return false;
        }

        // Check if user is the creator
        if ($user->id === $question->user_id) {
            return true;
        }

        // Check if user teaches the course
        if ($question->courseIdea && $question->courseIdea->course_id) {
            $teachingCourseIds = CourseService::getTeacherCurrentCoursesIDs($user->id);
            return in_array($question->courseIdea->course_id, $teachingCourseIds);
        }

        return false;
    }
}
