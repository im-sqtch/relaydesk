<?php

namespace App\Policies;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Auth\Access\Response;

/**
 * Who can do what inside a workspace.
 *
 * Owner: everything. Admin: settings, invitations and agents. Agent: work tickets only.
 * Non-members get a 404 instead of a 403, so workspaces can't be discovered by id.
 */
class WorkspacePolicy
{
    public function view(User $user, Workspace $workspace): Response
    {
        return $workspace->hasMember($user)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function update(User $user, Workspace $workspace): Response
    {
        return $this->requireManager($user, $workspace, 'Only owners and admins can change workspace settings.');
    }

    public function delete(User $user, Workspace $workspace): Response
    {
        return $this->requireRole($user, $workspace, [WorkspaceRole::Owner], 'Only the owner can delete the workspace.');
    }

    public function manageMembers(User $user, Workspace $workspace): Response
    {
        return $this->requireManager($user, $workspace, 'Only owners and admins can manage members.');
    }

    /**
     * Inviting someone as admin is reserved to the owner.
     */
    public function invite(User $user, Workspace $workspace, WorkspaceRole $role): Response
    {
        $allowed = $role === WorkspaceRole::Admin ? [WorkspaceRole::Owner] : [WorkspaceRole::Owner, WorkspaceRole::Admin];

        return $this->requireRole($user, $workspace, $allowed, "You can't invite people as {$role->label()}.");
    }

    public function updateMember(User $user, Workspace $workspace, User $member, WorkspaceRole $newRole): Response
    {
        $check = $this->canActOnMember($user, $workspace, $member);

        if ($check->denied()) {
            return $check;
        }

        if ($newRole === WorkspaceRole::Admin && $workspace->roleOf($user) !== WorkspaceRole::Owner) {
            return Response::deny('Only the owner can promote members to admin.');
        }

        return Response::allow();
    }

    /**
     * Managers remove others; any member except the owner can leave on their own.
     */
    public function removeMember(User $user, Workspace $workspace, User $member): Response
    {
        if ($user->is($member)) {
            if (! $workspace->hasMember($user)) {
                return Response::denyAsNotFound();
            }

            return $workspace->isOwnedBy($user)
                ? Response::deny('The owner cannot leave the workspace.')
                : Response::allow();
        }

        return $this->canActOnMember($user, $workspace, $member);
    }

    /**
     * Rules shared by role changes and removals of another member.
     */
    private function canActOnMember(User $user, Workspace $workspace, User $member): Response
    {
        $actorRole = $workspace->roleOf($user);

        if ($actorRole === null) {
            return Response::denyAsNotFound();
        }

        if (! $actorRole->canManageMembers()) {
            return Response::deny('Only owners and admins can manage members.');
        }

        $memberRole = $workspace->roleOf($member);

        if ($memberRole === null) {
            return Response::denyAsNotFound();
        }

        if ($user->is($member)) {
            return Response::deny('You cannot change your own role.');
        }

        if ($memberRole === WorkspaceRole::Owner) {
            return Response::deny('The workspace owner cannot be changed or removed.');
        }

        if ($memberRole === WorkspaceRole::Admin && $actorRole !== WorkspaceRole::Owner) {
            return Response::deny('Only the owner can manage admins.');
        }

        return Response::allow();
    }

    private function requireManager(User $user, Workspace $workspace, string $message): Response
    {
        return $this->requireRole($user, $workspace, [WorkspaceRole::Owner, WorkspaceRole::Admin], $message);
    }

    /**
     * @param  array<int, WorkspaceRole>  $roles
     */
    private function requireRole(User $user, Workspace $workspace, array $roles, string $message): Response
    {
        $role = $workspace->roleOf($user);

        if ($role === null) {
            return Response::denyAsNotFound();
        }

        return in_array($role, $roles, true) ? Response::allow() : Response::deny($message);
    }
}
