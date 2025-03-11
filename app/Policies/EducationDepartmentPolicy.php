<?php

namespace App\Policies;

use App\Models\Tenant\Education\EducationDepartment;
use App\Models\Tenant\Users\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class EducationDepartmentPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('educational-departments.view');
    }

    public function view(User $user, EducationDepartment $educationDepartment): bool
    {
        return $user->hasPermissionTo('educational-departments.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('educational-departments.create');
    }

    public function update(User $user, EducationDepartment $educationDepartment): bool
    {
        return $user->hasPermissionTo('educational-departments.update');
    }

    public function delete(User $user, EducationDepartment $educationDepartment): bool
    {
        return $user->hasPermissionTo('educational-departments.delete');
    }

    // Special policy for department moderators
    public function moderate(User $user, EducationDepartment $educationDepartment): bool
    {
        // Allow if user is specifically assigned as the moderator
        return $user->id === $educationDepartment->moderator_id;
    }
}