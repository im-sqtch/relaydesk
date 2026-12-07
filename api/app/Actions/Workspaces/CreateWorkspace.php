<?php

namespace App\Actions\Workspaces;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateWorkspace
{
    /**
     * Create a workspace owned by the given user and make it their current one.
     */
    public function handle(User $owner, string $name, ?string $timezone = null): Workspace
    {
        return DB::transaction(function () use ($owner, $name, $timezone) {
            $workspace = new Workspace([
                'name' => $name,
                'slug' => $this->uniqueSlug($name),
                'timezone' => $timezone ?? 'UTC',
            ]);
            $workspace->owner()->associate($owner);
            $workspace->save();

            $workspace->addMember($owner, WorkspaceRole::Owner);

            $owner->switchWorkspace($workspace);

            return $workspace;
        });
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'workspace';
        $slug = $base;

        while (Workspace::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.Str::lower(Str::random(5));
        }

        return $slug;
    }
}
