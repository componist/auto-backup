<?php

declare(strict_types=1);

namespace Componist\Backup\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BackupStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected string $status,
        protected string $message,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $appName = (string) config('app.name', 'App');

        return (new MailMessage)
            ->subject($this->status === 'success'
                ? 'Backup erfolgreich – '.$appName
                : 'Backup fehlgeschlagen – '.$appName)
            ->line($this->message);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [];
    }
}
