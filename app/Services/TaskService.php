<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use App\Models\ActivityLog;
use App\Notifications\TaskAssigned;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class TaskService
{
    /**
     * Create a new task
     */
    public function create(array $data, User $user): Task
    {
        return DB::transaction(function () use ($data, $user) {
            $task = Task::create([
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'status' => $data['status'] ?? 'pending',
                'priority' => $data['priority'] ?? 'medium',
                'due_date' => $data['due_date'] ?? null,
                'project_id' => $data['project_id'],
                'created_by' => $user->id,
            ]);

            // Assign users if provided
            if (isset($data['assigned_users']) && is_array($data['assigned_users'])) {
                $task->assignedUsers()->attach($data['assigned_users']);
                
                // Send notifications to assigned users
                $assignedUsers = User::whereIn('id', $data['assigned_users'])->get();
                Notification::send($assignedUsers, new TaskAssigned($task, $user));
            }

            ActivityLog::log('created', $task, $user, "Task '{$task->title}' was created");

            return $task->load('assignedUsers', 'creator', 'project');
        });
    }

    /**
     * Update a task
     */
    public function update(Task $task, array $data, User $user): Task
    {
        return DB::transaction(function () use ($task, $data, $user) {
            $oldData = $task->toArray();
            $oldStatus = $task->status;
            $oldAssignedUsers = $task->assignedUsers->pluck('id')->toArray();
            
            $task->update([
                'title' => $data['title'] ?? $task->title,
                'description' => $data['description'] ?? $task->description,
                'status' => $data['status'] ?? $task->status,
                'priority' => $data['priority'] ?? $task->priority,
                'due_date' => $data['due_date'] ?? $task->due_date,
            ]);

            // Update assigned users if provided
            if (isset($data['assigned_users']) && is_array($data['assigned_users'])) {
                $task->assignedUsers()->sync($data['assigned_users']);
                
                // Notify newly assigned users
                $newAssignedUsers = array_diff($data['assigned_users'], $oldAssignedUsers);
                if (!empty($newAssignedUsers)) {
                    $users = User::whereIn('id', $newAssignedUsers)->get();
                    Notification::send($users, new TaskAssigned($task, $user));
                }
            }

            $changes = array_diff_assoc($task->toArray(), $oldData);
            $description = "Task '{$task->title}' was updated";
            
            if ($oldStatus !== $task->status) {
                $description .= " - Status changed from {$oldStatus} to {$task->status}";
            }
            
            ActivityLog::log('updated', $task, $user, $description, $changes);

            return $task->load('assignedUsers', 'creator', 'project');
        });
    }

    /**
     * Delete a task
     */
    public function delete(Task $task, User $user): bool
    {
        return DB::transaction(function () use ($task, $user) {
            ActivityLog::log('deleted', $task, $user, "Task '{$task->title}' was deleted");
            
            return $task->delete();
        });
    }
}
