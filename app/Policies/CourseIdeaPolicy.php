<?php

namespace App\Policies;

use App\Models\Tenant\Education\EducationCategory;
use App\Models\Tenant\Users\User;
use App\Models\Tenant\Education\Course;
use App\Services\Tenant\Education\CourseService;
use Illuminate\Auth\Access\HandlesAuthorization;

class CourseIdeaPolicy
{
    /**
     * Create a new policy instance.
     */
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('courses-ideas.view');


    }

    public function view(User $user, Course $course): bool
    {
        $HasPermission = $user->hasPermissionTo('courses-ideas.view');
        $TeachingId=CourseService::getTeacherCurrentCoursesIDs($user->id);
        return $HasPermission && in_array($course->id,$TeachingId);

    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('educational-categories.create');
    }

    public function update(User $user, EducationCategory $educationCategory): bool
    {
        return $user->hasPermissionTo('educational-categories.update');
    }

    public function delete(User $user, EducationCategory $educationCategory): bool
    {
        return $user->hasPermissionTo('educational-categories.delete');
    }
}

