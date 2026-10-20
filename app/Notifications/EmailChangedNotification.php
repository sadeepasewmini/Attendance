<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailChangedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $oldEmail,
        public string $newEmail
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $name = is_object($notifiable) && isset($notifiable->name) ? $notifiable->name : 'User';

        return (new MailMessage)
            ->subject('Security Alert: Your Account Email Address Was Changed')
            ->greeting('Hello '.$name.',')
            ->line('Your account email address for INSCRIPT Attendance & Project Command was successfully updated:')
            ->line('• Previous Email: '.$this->oldEmail)
            ->line('• New Email: '.$this->newEmail)
            ->line('If you initiated this change, please use your new email address for future logins.')
            ->line('If you did NOT request this email change, please alert your system administrator immediately to protect your account.')
            ->salutation('Regards, INSCRIPT Security Team');
    }
}
