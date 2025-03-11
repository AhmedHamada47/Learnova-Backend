<?php

namespace App\Policies;

use App\Models\Tenant\Education\EducationLevel;
use App\Models\Tenant\Users\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class EducationLevelPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('educational-levels.view');
    }

    public function view(User $user, EducationLevel $educationLevel): bool
    {
        return $user->hasPermissionTo('educational-levels.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('educational-levels.create');
    }

    public function update(User $user, EducationLevel $educationLevel): bool
    {
        return $user->hasPermissionTo('educational-levels.update');
    }

    public function delete(User $user, EducationLevel $educationLevel): bool
    {
        return $user->hasPermissionTo('educational-levels.delete');
    }
}