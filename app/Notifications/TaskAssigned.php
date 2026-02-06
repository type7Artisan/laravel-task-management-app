<?php

namespace App\Notifications;

use App\Models\Task;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TaskAssigned extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public Task $task,
        public User $assignedBy
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
                    ->subject('New Task Assigned: ' . $this->task->title)
                    ->line('You have been assigned to a new task.')
                    ->line('Task: ' . $this->task->title)
                    ->line('Project: ' . $this->task->project->name)
                    ->line('Priority: ' . ucfirst($this->task->priority))
                    ->when($this->task->due_date, function ($mail) {
                        return $mail->line('Due Date: ' . $this->task->due_date->format('M d, Y'));
                    })
                    ->action('View Task', route('tasks.show', $this->task))
                    ->line('Thank you for using our application!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'task_id' => $this->task->id,
            'task_title' => $this->task->title,
            'project_name' => $this->task->project->name,
            'assigned_by' => $this->assignedBy->name,
            'message' => "You have been assigned to task: {$this->task->title}",
        ];
    }
}
