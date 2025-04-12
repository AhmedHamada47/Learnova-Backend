<?php

namespace App\Policies;

use App\Models\Tenant\Users\User;
use App\Models\Tenant\Examination\Question;
use Illuminate\Auth\Access\HandlesAuthorization;

class QuestionPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true; // Adjust based on your permission logic
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Question $question): bool
    {
        return true; // Adjust based on your permission logic
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return true; // Adjust based on your permission logic
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Question $question): bool
    {
        // Allow update if user created the question or has admin role
        return $user->id === $question->user_id || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Question $question): bool
    {
        // Allow delete if user created the question or has admin role
        return $user->id === $question->user_id || $user->hasRole('admin');
    }
}
