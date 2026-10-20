<?php

namespace App\Notifications;

use App\Models\UserInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UserInvitationNotification extends Notification
{
    use Queueable;

    public function __construct(
        public UserInvitation $invitation,
        public string $plainToken
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $acceptUrl = route('invitation.accept', ['token' => $this->plainToken]);
        $expiresAt = $this->invitation->expires_at->format('l, F j, Y \a\t g:i A');

        return (new MailMessage)
            ->subject('Invitation to Join INSCRIPT Attendance & Project Command')
            ->greeting('Hello '.$this->invitation->name.',')
            ->line('You have been invited by '.($this->invitation->invitedBy?->name ?? 'an Administrator').' to join the INSCRIPT Employee Attendance & Task Tracker Dashboard.')
            ->line('• Assigned Role: '.strtoupper($this->invitation->role))
            ->line('• Registered Email: '.$this->invitation->email)
            ->action('Accept Invitation & Set Password', $acceptUrl)
            ->line('This single-use invitation link is secure and will expire on '.$expiresAt.'.')
            ->line('If you did not expect this invitation, you may ignore this email.')
            ->salutation('Regards, INSCRIPT Management Team');
    }
}
