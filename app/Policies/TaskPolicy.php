<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    /**
     * Determine if the user can view any tasks.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine if the user can view the task.
     */
    public function view(User $user, Task $task): bool
    {
        // User can view if they are admin, created it, assigned to it, or are a project member
        return $user->isAdmin() || 
               $task->created_by === $user->id || 
               $task->isAssignedTo($user) ||
               $task->project->hasMember($user);
    }

    /**
     * Determine if the user can create tasks.
     */
    public function create(User $user): bool
    {
        return true; // Any authenticated user can create tasks in projects they're part of
    }

    /**
     * Determine if the user can update the task.
     */
    public function update(User $user, Task $task): bool
    {
        return $user->isAdmin() || 
               $task->project->isOwner($user) ||
               ($task->isAssignedTo($user) && $user->canManageProjects());
    }

    /**
     * Determine if the user can delete the task.
     */
    public function delete(User $user, Task $task): bool
    {
        return $user->isAdmin() || 
               $task->created_by === $user->id ||
               $task->project->isOwner($user);
    }
}
