<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordChangedNotification extends Notification
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Security Alert: Your Password Was Changed')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('Your account password for INSCRIPT Attendance & Project Command was successfully changed on '.now()->format('l, F j, Y \a\t g:i A').'.')
            ->line('All other active sessions on other devices have been automatically invalidated for your security.')
            ->line('If you initiated this change, no further action is required.')
            ->line('If you did NOT change your password, please contact your system administrator or reset your credentials immediately.')
            ->salutation('Regards, INSCRIPT Security Team');
    }
}
