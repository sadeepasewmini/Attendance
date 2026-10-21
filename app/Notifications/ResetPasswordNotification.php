<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $token
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $resetUrl = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        $expireMinutes = (int) config('auth.passwords.users.expire', 60);
        $name = ! empty($notifiable->name) ? trim((string) $notifiable->name) : null;
        $greeting = $name ? "Hello {$name}," : 'Hello,';

        return (new MailMessage)
            ->subject('Password Reset Request — Employee Attendance Dashboard')
            ->greeting($greeting)
            ->line('You are receiving this email because a password reset request was received for your account.')
            ->action('Reset Password', $resetUrl)
            ->line("This password reset link will expire in {$expireMinutes} minutes.")
            ->line('If you did not request a password reset, no further action is required and you may safely ignore this email.')
            ->line('Security Reminder: For your security, never share or forward this password reset link to anyone.')
            ->salutation('Regards, '.config('app.name', 'Employee Attendance Dashboard'));
    }
}
