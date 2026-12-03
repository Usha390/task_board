<?php

namespace App\Notifications;

use App\Models\Task;
use Illuminate\Notifications\Notification;

class TaskNotification extends Notification
{
    public function __construct(
        public Task $task,
        public string $kind,
        public string $message,
    ) {
    }

    // Shudhu app er bhitore (database e save hoy)
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    // Eta-i notifications.data column e JSON hishebe save hoy
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->kind,
            'message' => $this->message,
            'task_id' => $this->task->id,
            'task_title' => $this->task->title,
        ];
    }
}