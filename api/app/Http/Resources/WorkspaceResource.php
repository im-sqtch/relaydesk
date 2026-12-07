<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Workspace
 */
class WorkspaceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'name' => $this->name,
            'slug' => $this->slug,
            'timezone' => $this->timezone,
            'role' => $this->whenPivotLoadedAs('membership', 'workspace_user', fn () => $this->membership->role->value),
            'is_owner' => $request->user() ? $this->isOwnedBy($request->user()) : false,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
