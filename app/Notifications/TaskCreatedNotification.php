<?php

namespace App\Notifications;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TaskCreatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Task $task
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Новая задача создана')
            ->greeting('Здравствуйте!')
            ->line('Вам назначена новая задача: ' . $this->task->title)
            ->line('Описание: ' . $this->task->description)
            ->line('Статус: ' . $this->getStatusLabel($this->task->status))
            ->when($this->task->completed_at, function ($mail) {
                return $mail->line('Дата завершения: ' . $this->task->completed_at->format('d.m.Y H:i'));
            })
            ->action('Просмотреть задачу', url('/api/tasks/' . $this->task->id))
            ->line('Спасибо за использование нашего приложения!');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'task_id' => $this->task->id,
            'task_title' => $this->task->title,
        ];
    }

    private function getStatusLabel(string $status): string
    {
        return match ($status) {
            'planned' => 'Запланировано',
            'in_progress' => 'В работе',
            'done' => 'Выполнено',
            default => $status,
        };
    }
}
