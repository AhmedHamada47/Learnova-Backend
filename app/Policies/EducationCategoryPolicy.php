<?php

namespace App\Policies;

use App\Models\Tenant\Education\EducationCategory;
use App\Models\Tenant\Users\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class EducationCategoryPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('educational-categories.view');
    }

    public function view(User $user, EducationCategory $educationCategory): bool
    {
        return $user->hasPermissionTo('educational-categories.view');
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