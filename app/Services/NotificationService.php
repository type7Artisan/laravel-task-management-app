<?php

namespace App\Services;

use App\Models\User;
use App\Models\Task;
use App\Notifications\TaskAssigned;
use App\Notifications\TaskDueReminder;
use Illuminate\Support\Facades\Notification;

class NotificationService
{
    /**
     * Send task assignment notification
     */
    public function notifyTaskAssigned(Task $task, User $assignedTo, User $assignedBy): void
    {
        $assignedTo->notify(new TaskAssigned($task, $assignedBy));
    }

    /**
     * Send task due reminder
     */
    public function notifyTaskDueReminder(Task $task): void
    {
        $users = $task->assignedUsers;
        Notification::send($users, new TaskDueReminder($task));
    }

    /**
     * Send notifications for overdue tasks
     */
    public function notifyOverdueTasks(): void
    {
        $overdueTasks = Task::overdue()->with('assignedUsers')->get();
        
        foreach ($overdueTasks as $task) {
            $this->notifyTaskDueReminder($task);
        }
    }
}
