<?php

namespace App\Policies;

use App\Models\Contact;
use App\Models\User;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Auth\Access\Response;

/**
 * Contacts are already limited to the current workspace by the global scope,
 * so these rules only look at the user's role in it.
 */
class ContactPolicy
{
    public function __construct(private readonly CurrentWorkspace $currentWorkspace) {}

    public function viewAny(User $user): bool
    {
        return $this->currentWorkspace->role() !== null;
    }

    public function view(User $user, Contact $contact): bool
    {
        return $this->belongsToCurrentWorkspace($contact);
    }

    public function create(User $user): bool
    {
        return $this->currentWorkspace->role() !== null;
    }

    public function update(User $user, Contact $contact): bool
    {
        return $this->belongsToCurrentWorkspace($contact);
    }

    /**
     * Agents can edit contacts but not delete them.
     */
    public function delete(User $user, Contact $contact): Response
    {
        if (! $this->belongsToCurrentWorkspace($contact)) {
            return Response::denyAsNotFound();
        }

        return $this->currentWorkspace->role()?->canManageMembers()
            ? Response::allow()
            : Response::deny('Only owners and admins can delete contacts.');
    }

    private function belongsToCurrentWorkspace(Contact $contact): bool
    {
        return $contact->workspace_id === $this->currentWorkspace->id();
    }
}
