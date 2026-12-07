<?php

namespace App\Models;

use App\Enums\WorkspaceRole;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * A user's membership in a workspace, with their role.
 *
 * @property WorkspaceRole $role
 */
class Membership extends Pivot
{
    protected $table = 'workspace_user';

    public $incrementing = true;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => WorkspaceRole::class,
        ];
    }
}
