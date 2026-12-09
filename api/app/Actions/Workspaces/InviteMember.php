<?php

namespace App\Actions\Workspaces;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use App\Notifications\WorkspaceInvitationNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InviteMember
{
    /**
     * Invite an email address to the workspace. A pending invitation for the same
     * email is replaced, so "resend" is the same call.
     */
    public function handle(Workspace $workspace, User $inviter, string $email, WorkspaceRole $role): WorkspaceInvitation
    {
        $email = Str::lower(trim($email));

        $alreadyMember = $workspace->members()->where('users.email', $email)->exists();

        if ($alreadyMember) {
            throw ValidationException::withMessages([
                'email' => 'This person is already a member of the workspace.',
            ]);
        }

        $invitation = DB::transaction(function () use ($workspace, $inviter, $email, $role) {
            WorkspaceInvitation::acrossWorkspaces()
                ->whereBelongsTo($workspace)
                ->where('email', $email)
                ->whereNull('accepted_at')
                ->delete();

            $invitation = new WorkspaceInvitation([
                'email' => $email,
                'role' => $role,
                'expires_at' => now()->addDays(WorkspaceInvitation::VALID_FOR_DAYS),
            ]);
            $invitation->workspace()->associate($workspace);
            $invitation->invitedBy()->associate($inviter);
            $invitation->save();

            return $invitation;
        });

        Notification::route('mail', $email)->notify(new WorkspaceInvitationNotification($invitation));

        return $invitation;
    }
}
