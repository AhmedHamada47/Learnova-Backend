<?php

namespace App\Policies;

use App\Models\Tenant\Education\EducationSemester;
use App\Models\Tenant\Users\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class EducationSemesterPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('education-semesters.view');
    }

    public function view(User $user, EducationSemester $educationSemester): bool
    {
        return $user->hasPermissionTo('education-semesters.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('education-semesters.create');
    }

    public function update(User $user, EducationSemester $educationSemester): bool
    {
        return $user->hasPermissionTo('education-semesters.update');
    }

    public function delete(User $user, EducationSemester $educationSemester): bool
    {
        return $user->hasPermissionTo('education-semesters.delete');
    }
}