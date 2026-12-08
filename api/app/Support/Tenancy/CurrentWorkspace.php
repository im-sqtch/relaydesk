<?php

namespace App\Support\Tenancy;

use App\Enums\WorkspaceRole;
use App\Models\Workspace;
use LogicException;

/**
 * Holds the workspace (tenant) the current request or job runs in.
 * Registered as a scoped singleton, so it resets between requests and queued jobs.
 */
class CurrentWorkspace
{
    private ?Workspace $workspace = null;

    private ?WorkspaceRole $role = null;

    public function set(Workspace $workspace, ?WorkspaceRole $role = null): void
    {
        $this->workspace = $workspace;
        $this->role = $role;
    }

    public function forget(): void
    {
        $this->workspace = null;
        $this->role = null;
    }

    public function check(): bool
    {
        return $this->workspace !== null;
    }

    public function get(): ?Workspace
    {
        return $this->workspace;
    }

    public function getOrFail(): Workspace
    {
        return $this->workspace ?? throw new LogicException('No workspace has been resolved for this request.');
    }

    public function id(): ?int
    {
        return $this->workspace?->getKey();
    }

    /**
     * The authenticated user's role in the current workspace.
     */
    public function role(): ?WorkspaceRole
    {
        return $this->role;
    }

    /**
     * Run a callback inside another workspace, then restore the previous one.
     * Useful for queued jobs and console commands.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function runAs(Workspace $workspace, callable $callback): mixed
    {
        [$previous, $previousRole] = [$this->workspace, $this->role];

        $this->set($workspace);

        try {
            return $callback();
        } finally {
            $this->workspace = $previous;
            $this->role = $previousRole;
        }
    }
}
