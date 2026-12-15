<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;
use App\Support\Tenancy\CurrentWorkspace;

/**
 * Every member works tickets; tickets are never deleted, only solved or closed.
 */
class TicketPolicy
{
    public function __construct(private readonly CurrentWorkspace $currentWorkspace) {}

    public function viewAny(User $user): bool
    {
        return $this->currentWorkspace->role() !== null;
    }

    public function view(User $user, Ticket $ticket): bool
    {
        return $ticket->workspace_id === $this->currentWorkspace->id();
    }

    public function create(User $user): bool
    {
        return $this->currentWorkspace->role() !== null;
    }

    public function update(User $user, Ticket $ticket): bool
    {
        return $ticket->workspace_id === $this->currentWorkspace->id();
    }
}
