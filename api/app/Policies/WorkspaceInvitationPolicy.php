<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WorkspaceInvitation;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;

class WorkspaceInvitationPolicy
{
    /**
     * Revoking follows the same rule as inviting with that role.
     */
    public function delete(User $user, WorkspaceInvitation $invitation): Response
    {
        return Gate::forUser($user)->inspect('invite', [$invitation->workspace, $invitation->role]);
    }
}
