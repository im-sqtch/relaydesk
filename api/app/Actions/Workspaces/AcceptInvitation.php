<?php

namespace App\Actions\Workspaces;

use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AcceptInvitation
{
    public function handle(WorkspaceInvitation $invitation, User $user): Workspace
    {
        if (! $invitation->isPending()) {
            throw ValidationException::withMessages([
                'invitation' => 'This invitation has expired or was already used.',
            ]);
        }

        // The link only works for the address it was sent to.
        if (Str::lower($user->email) !== $invitation->email) {
            throw ValidationException::withMessages([
                'invitation' => 'This invitation was sent to a different email address.',
            ]);
        }

        return DB::transaction(function () use ($invitation, $user) {
            // Lock the row so two clicks on the same link can't both succeed.
            $locked = WorkspaceInvitation::acrossWorkspaces()->lockForUpdate()->findOrFail($invitation->getKey());

            if ($locked->accepted_at !== null) {
                throw ValidationException::withMessages([
                    'invitation' => 'This invitation was already used.',
                ]);
            }

            $workspace = $locked->workspace;

            if (! $workspace->hasMember($user)) {
                $workspace->addMember($user, $locked->role);
            }

            $locked->forceFill(['accepted_at' => now()])->save();
            $user->switchWorkspace($workspace);

            return $workspace;
        });
    }
}
