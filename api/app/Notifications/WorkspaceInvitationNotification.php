<?php

namespace App\Notifications;

use App\Models\WorkspaceInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WorkspaceInvitationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly WorkspaceInvitation $invitation)
    {
        $this->afterCommit();
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $workspace = $this->invitation->workspace;
        $inviter = $this->invitation->invitedBy?->name ?? 'A teammate';

        return (new MailMessage)
            ->subject("You're invited to join {$workspace->name} on Relaydesk")
            ->greeting('Hello!')
            ->line("{$inviter} invited you to join {$workspace->name} as {$this->invitation->role->label()}.")
            ->action('Accept invitation', $this->invitation->frontendAcceptUrl())
            ->line('This invitation expires on '.$this->invitation->expires_at->toDayDateTimeString().' (UTC).')
            ->line("If you weren't expecting it, you can ignore this email.");
    }
}
