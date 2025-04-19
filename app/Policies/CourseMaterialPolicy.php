<?php

namespace App\Policies;

use App\Models\Tenant\Education\CourseMaterial;
use App\Models\Tenant\Users\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use App\Models\Tenant\Education\Course;
use App\Services\Tenant\Education\CourseService;


class CourseMaterialPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('lessons.view');
    }

    public function view(User $user, CourseMaterial $material): bool
    {
        $HasPermission = $user->hasPermissionTo('lessons.view');
        $TeachingId = CourseService::getTeacherCurrentCoursesIDs($user->id);
        return $HasPermission && in_array($material->course_id, $TeachingId);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('lessons.create');
    }

    public function update(User $user, CourseMaterial $material): bool
    {
        $HasPermission = $user->hasPermissionTo('lessons.update');
        $TeachingId = CourseService::getTeacherCurrentCoursesIDs($user->id);
        return $HasPermission && in_array($material->course_id, $TeachingId);
    }

    public function delete(User $user, CourseMaterial $material): bool
    {
        $HasPermission = $user->hasPermissionTo('lessons.delete');
        $TeachingId = CourseService::getTeacherCurrentCoursesIDs($user->id);
        return $HasPermission && in_array($material->course_id, $TeachingId);
    }
}