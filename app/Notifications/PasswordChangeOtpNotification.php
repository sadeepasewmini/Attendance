<?php

namespace App\Notifications;

use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordChangeOtpNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public string $otp,
        public Carbon $expiresAt
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $userName = ! empty($notifiable->name) ? trim((string) $notifiable->name) : 'User';
        $userEmail = ! empty($notifiable->email) ? (string) $notifiable->email : '';

        return (new MailMessage)
            ->subject('Your Password Change Verification Code')
            ->view('emails.password-change-otp', [
                'otp' => $this->otp,
                'userName' => $userName,
                'userEmail' => $userEmail,
                'expiresAt' => $this->expiresAt->timezone(config('app.timezone', 'Asia/Colombo'))->format('h:i A'),
            ]);
    }
}
