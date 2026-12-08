<?php

namespace App\Models\Concerns;

use App\Models\Scopes\WorkspaceScope;
use App\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * For models that live inside a workspace (contacts, tickets, channels...).
 * Queries are scoped to the current workspace and new records are stamped with it.
 *
 * @mixin \Illuminate\Database\Eloquent\Model
 */
trait BelongsToWorkspace
{
    public static function bootBelongsToWorkspace(): void
    {
        static::addGlobalScope(new WorkspaceScope);

        static::creating(function (self $model) {
            if ($model->getAttribute('workspace_id') === null) {
                $model->setAttribute('workspace_id', app(CurrentWorkspace::class)->getOrFail()->getKey());
            }
        });
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * Query across every workspace, for admin tooling and scheduled jobs.
     */
    public static function acrossWorkspaces(): Builder
    {
        return static::withoutGlobalScope(WorkspaceScope::class);
    }
}
