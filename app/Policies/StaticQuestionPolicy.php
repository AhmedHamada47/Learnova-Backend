<?php

namespace App\Policies;

use App\Models\Tenant\Examination\StaticQuestion;
use App\Models\Tenant\Users\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class StaticQuestionPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('examination.questions.view');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, StaticQuestion $staticQuestion): bool
    {
        return $user->can('examination.questions.view');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('examination.questions.create');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, StaticQuestion $staticQuestion): bool
    {
        return $user->can('examination.questions.update');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, StaticQuestion $staticQuestion): bool
    {
        return $user->can('examination.questions.delete');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, StaticQuestion $staticQuestion): bool
    {
        return $user->can('examination.questions.update');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, StaticQuestion $staticQuestion): bool
    {
        return $user->can('examination.questions.delete');
    }
}