<?php

namespace App\Policies;

use App\Models\Tenant\Users\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ExamCategoryPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any exam categories.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('exam-categories.view');
    }

    /**
     * Determine whether the user can view the exam category.
     */
    public function view(User $user): bool
    {
        return $user->hasPermissionTo('exam-categories.view');
    }

    /**
     * Determine whether the user can create exam categories.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('exam-categories.create');
    }

    /**
     * Determine whether the user can update the exam category.
     */
    public function update(User $user): bool
    {
        return $user->hasPermissionTo('exam-categories.update');
    }

    /**
     * Determine whether the user can delete the exam category.
     */
    public function delete(User $user): bool
    {
        return $user->hasPermissionTo('exam-categories.delete');
    }
}
