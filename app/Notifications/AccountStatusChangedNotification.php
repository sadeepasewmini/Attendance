<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountStatusChangedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $status,
        public ?string $reason = null
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('Account Status Update: '.ucfirst($this->status))
            ->greeting('Hello '.$notifiable->name.',');

        if ($this->status === 'active') {
            $mail->line('Your account on INSCRIPT Attendance & Project Command has been activated.')
                ->line('You may now sign in using your registered credentials.')
                ->action('Sign In', route('login'));
        } else {
            $mail->line('Your account on INSCRIPT Attendance & Project Command has been deactivated by an administrator.')
                ->line('Your active login sessions have been terminated.')
                ->line('If you believe this was done in error, please contact your system administrator.');
        }

        if ($this->reason) {
            $mail->line('Reason provided: '.$this->reason);
        }

        return $mail->salutation('Regards, INSCRIPT Administration');
    }
}
