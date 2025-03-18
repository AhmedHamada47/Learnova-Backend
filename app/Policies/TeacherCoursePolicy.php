<?php

namespace App\Policies;

use App\Models\Tenant\Education\TeacherCourse;
use App\Models\Tenant\Users\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class TeacherCoursePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        // Assuming you have a permission for managing teacher assignments
        return $user->hasAnyPermission(['instructors.view', 'educational-courses.view']);
    }

    public function view(User $user, TeacherCourse $teacherCourse): bool
    {
        // Allow viewing if the user is the assigned teacher or has appropriate permissions
        return $user->id === $teacherCourse->user_id ||
               $user->hasAnyPermission(['instructors.view', 'educational-courses.view']);
    }

    public function create(User $user): bool
    {
        // Only users with instructor create permission can assign teachers to courses
        return $user->hasPermissionTo('instructors.create');
    }

    public function update(User $user, TeacherCourse $teacherCourse): bool
    {
        return $user->hasPermissionTo('instructors.update');
    }

    public function delete(User $user, TeacherCourse $teacherCourse): bool
    {
        return $user->hasPermissionTo('instructors.delete');
    }
}