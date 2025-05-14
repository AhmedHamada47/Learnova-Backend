<?php

namespace App\Policies;

use App\Models\Tenant\Examination\OfflineExam;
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
    public function view(User $user, OfflineExam $offlineExam): bool
    {
        $hasPermission = $user->hasPermissionTo('offline-exams.view');
        $teachingId = CourseService::getTeacherCurrentCoursesIDs($user->id);
        return $hasPermission && in_array($offlineExam->course_id, $teachingId);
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
    public function update(User $user, OfflineExam $offlineExam): bool
    {
        $hasPermission = $user->hasPermissionTo('offline-exams.update');
        $teachingId = CourseService::getTeacherCurrentCoursesIDs($user->id);
        return $hasPermission && in_array($offlineExam->course_id, $teachingId);
    }

    /**
     * Determine whether the user can delete the offline exam.
     */
    public function delete(User $user, OfflineExam $offlineExam): bool
    {
        $hasPermission = $user->hasPermissionTo('offline-exams.delete');
        $teachingId = CourseService::getTeacherCurrentCoursesIDs($user->id);
        return $hasPermission && in_array($offlineExam->course_id, $teachingId);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, OfflineExam $offlineExam): bool
    {
        $hasPermission = $user->hasPermissionTo('offline-exams.restore');
        $teachingId = CourseService::getTeacherCurrentCoursesIDs($user->id);
        return $hasPermission && in_array($offlineExam->course_id, $teachingId);
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, OfflineExam $offlineExam): bool
    {
        $hasPermission = $user->hasPermissionTo('offline-exams.forceDelete');
        $teachingId = CourseService::getTeacherCurrentCoursesIDs($user->id);
        return $hasPermission && in_array($offlineExam->course_id, $teachingId);
    }

    /**
     * Determine whether the user can manage the model.
     */
    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('offline-exams.marks');
    }
}
