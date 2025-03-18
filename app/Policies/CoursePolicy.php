<?php

namespace App\Policies;

use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Users\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class CoursePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('educational-courses.view');
    }

    public function view(User $user, Course $course): bool
    {
        $HasPermission = $user->hasPermissionTo('educational-courses.view');
        $TeachingId=CourseService::getTeacherCurrentCoursesIDs($user->id);
        return $HasPermission && in_array($course->id,$TeachingId);
    }

    public function create(User $user): bool
    {
        $HasPermission = $user->hasPermissionTo('educational-courses.create');
        $TeachingId=CourseService::getTeacherCurrentCoursesIDs($user->id);
        return $HasPermission && in_array($course->id,$TeachingId);
    }

    public function update(User $user, Course $course): bool
    {
        $HasPermission = $user->hasPermissionTo('educational-courses.update');
        $TeachingId=CourseService::getTeacherCurrentCoursesIDs($user->id);
        return $HasPermission && in_array($course->id,$TeachingId);    }

    public function delete(User $user, Course $course): bool
    {
        $HasPermission = $user->hasPermissionTo('educational-courses.delete');
        $TeachingId=CourseService::getTeacherCurrentCoursesIDs($user->id);
        return $HasPermission && in_array($course->id,$TeachingId);    }
}