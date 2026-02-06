<?php

namespace App\Notifications;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TaskDueReminder extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public Task $task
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
        $isOverdue = $this->task->isOverdue();
        
        return (new MailMessage)
                    ->subject($isOverdue ? 'Overdue Task: ' . $this->task->title : 'Task Due Reminder: ' . $this->task->title)
                    ->line($isOverdue ? 'This task is overdue!' : 'This task is due soon.')
                    ->line('Task: ' . $this->task->title)
                    ->line('Project: ' . $this->task->project->name)
                    ->line('Due Date: ' . $this->task->due_date->format('M d, Y'))
                    ->line('Status: ' . ucfirst(str_replace('_', ' ', $this->task->status)))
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
            'due_date' => $this->task->due_date->format('Y-m-d'),
            'is_overdue' => $this->task->isOverdue(),
            'message' => $this->task->isOverdue() 
                ? "Task '{$this->task->title}' is overdue!" 
                : "Task '{$this->task->title}' is due soon.",
        ];
    }
}
