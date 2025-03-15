<?php

namespace App\Policies;

use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Users\User;
use App\Services\Tenant\Education\CourseService;
use Illuminate\Auth\Access\HandlesAuthorization;

class OfflineExamPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any offline exams.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('offline-exams.view');
    }

    /**
     * Determine whether the user can view the offline exam.
     */
    public function view(User $user,Course $course): bool
    {
        $hasPermission = $user->hasPermissionTo('offline-exams.view');
        $teachingId = CourseService::getTeacherCurrentCoursesIDs($user->id);
        return $hasPermission && in_array($course->id, $teachingId);
    }

    /**
     * Determine whether the user can create offline exams.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('offline-exams.create');
    }

    /**
     * Determine whether the user can update the offline exam.
     */
    public function update(User $user): bool
    {
        return $user->hasPermissionTo('offline-exams.update');
    }

    /**
     * Determine whether the user can delete the offline exam.
     */
    public function delete(User $user): bool
    {
        return $user->hasPermissionTo('offline-exams.delete');
    }

    /**
     * Determine whether the user can manage marks for the offline exam.
     */
    public function manageMarks(User $user): bool
    {
        return $user->hasPermissionTo('offline-exams.marks');
    }
}
