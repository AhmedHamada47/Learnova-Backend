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

    public function create(User $user, Course $course): bool
    {
        $HasPermission = $user->hasPermissionTo('courses-ideas.create');
        $TeachingId=CourseService::getTeacherCurrentCoursesIDs($user->id);
        return $HasPermission && in_array($course->id,$TeachingId);
    }

    public function update(User $user,Course $course): bool
    {
        $HasPermission = $user->hasPermissionTo('courses-ideas.update');
        $TeachingId=CourseService::getTeacherCurrentCoursesIDs($user->id);
        return $HasPermission && in_array($course->id,$TeachingId);
    }

    public function delete(User $user, Course $course): bool
    {
        $HasPermission = $user->hasPermissionTo('courses-ideas.delete');
        $TeachingId=CourseService::getTeacherCurrentCoursesIDs($user->id);
        return $HasPermission && in_array($course->id,$TeachingId);
    }
}





// <?php

// namespace App\Policies;

// use App\Models\Tenant\Education\CourseIdea;
// use App\Models\Tenant\Users\User;
// use Illuminate\Auth\Access\HandlesAuthorization;

// class CourseIdeaPolicy
// {
//     use HandlesAuthorization;

//     public function viewAny(User $user): bool
//     {
//         return $user->hasPermissionTo('courses-ideas.view');
//     }

//     public function view(User $user, CourseIdea $idea): bool
//     {
//         return $user->hasPermissionTo('courses-ideas.view');
//     }

//     public function create(User $user): bool
//     {
//         return $user->hasPermissionTo('courses-ideas.create');
//     }

//     public function update(User $user, CourseIdea $idea): bool
//     {
//         // Allow if user is the creator of the idea or has update permission
//         return $user->id === $idea->user_id || $user->hasPermissionTo('courses-ideas.update');
//     }

//     public function delete(User $user, CourseIdea $idea): bool
//     {
//         // Allow if user is the creator of the idea or has delete permission
//         return $user->id === $idea->user_id || $user->hasPermissionTo('courses-ideas.delete');
//     }

//     public function explain(User $user, CourseIdea $idea): bool
//     {
//         // Check if user is teacher for this course
//         return $user->teachingCourses()->where('course_id', $idea->course_id)->exists();
//     }
// }

