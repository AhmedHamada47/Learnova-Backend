<?php

namespace App\Policies;

use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Examination\OnlineExam;
use App\Models\Tenant\Users\User;
use App\Services\Tenant\Education\CourseService;
use Illuminate\Auth\Access\HandlesAuthorization;

class OnlineExamPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any online exams.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('online-exams.view');
    }

    /**
     * Determine whether the user can view the online exam.
     */
    public function view(User $user, OnlineExam $onlineExam): bool
    {
        $hasPermission = $user->hasPermissionTo('online-exams.view');
        $teachingId = CourseService::getTeacherCurrentCoursesIDs($user->id);
        return $hasPermission && in_array($onlineExam->course_id, $teachingId);
    }

    /**
     * Determine whether the user can create online exams.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('online-exams.create');
    }

    /**
     * Determine whether the user can update the online exam.
     */
    public function update(User $user, OnlineExam $onlineExam): bool
    {
       $hasPermission = $user->hasPermissionTo('online-exams.update');
       $teachingId = CourseService::getTeacherCurrentCoursesIDs($user->id);
       return $hasPermission && in_array($onlineExam->course_id, $teachingId);
        /*return true;*/
    }

    /**
     * Determine whether the user can delete the online exam.
     */
    public function delete(User $user, OnlineExam $onlineExam): bool
    {
        $hasPermission = $user->hasPermissionTo('online-exams.delete');
        $teachingId = CourseService::getTeacherCurrentCoursesIDs($user->id);
        return $hasPermission && in_array($onlineExam->course_id, $teachingId);
    }
}
