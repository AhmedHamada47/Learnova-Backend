<?php

namespace App\Policies;

use App\Models\Tenant\Education\CourseMaterial;
use App\Models\Tenant\Users\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use App\Models\Tenant\Education\Course;


class CourseMaterialPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('lessons.view');
    }

    public function view(User $user,Course $course): bool
    {
        $HasPermission = $user->hasPermissionTo('lessons.view');
        $TeachingId=CourseService::getTeacherCurrentCoursesIDs($user->id);
        return $HasPermission && in_array($course->id,$TeachingId);    }

    public function create(User $user): bool
    {
        $HasPermission = $user->hasPermissionTo('lessons.create');
        $TeachingId=CourseService::getTeacherCurrentCoursesIDs($user->id);
        return $HasPermission && in_array($course->id,$TeachingId);    }

    public function update(User $user,Course $course): bool
    {
        
        $HasPermission = $user->hasPermissionTo('lessons.update');
        $TeachingId=CourseService::getTeacherCurrentCoursesIDs($user->id);
        return $HasPermission && in_array($course->id,$TeachingId);
    }

    public function delete(User $user,Course $course): bool
    {
    
        $HasPermission = $user->hasPermissionTo('lessons.delete');
        $TeachingId=CourseService::getTeacherCurrentCoursesIDs($user->id);
        return $HasPermission && in_array($course->id,$TeachingId);
    }
}