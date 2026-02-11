<?php

namespace App\Policies;

use App\Models\Progress;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ProgressPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Progress $progress): bool
    {
        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user, Task $task): bool
    {
        // Ej: usuario es responsable de la tarea o jefe del dept
        return $user->id === $task->activity->product->department->head_id || $user->isAdmin();
    }

    public function approve(User $user, Progress $progress): bool
    {
        return $user->isAdmin() || $user->role === User::ROLE_SUPERVISOR;
    }
    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Progress $progress): bool
    {
        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Progress $progress): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Progress $progress): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Progress $progress): bool
    {
        return false;
    }
}
