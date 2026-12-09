<?php

namespace App\Models;

use App\Enums\WorkspaceRole;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

/**
 * @property WorkspaceRole $role
 * @property \Illuminate\Support\Carbon $expires_at
 * @property \Illuminate\Support\Carbon|null $accepted_at
 */
#[Fillable(['email', 'role', 'expires_at'])]
class WorkspaceInvitation extends Model
{
    use BelongsToWorkspace, HasUlids;

    public const VALID_FOR_DAYS = 7;

    /**
     * @return array<int, string>
     */
    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => WorkspaceRole::class,
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->whereNull('accepted_at')->where('expires_at', '>', now());
    }

    public function isPending(): bool
    {
        return $this->accepted_at === null && $this->expires_at->isFuture();
    }

    /**
     * Signed API URL that accepts the invitation. It stops working when the invitation expires.
     */
    public function signedAcceptUrl(): string
    {
        return URL::temporarySignedRoute('invitations.accept', $this->expires_at, [
            'invitation' => $this->public_id,
        ]);
    }

    /**
     * Link sent by email: the SPA page that confirms and calls the signed API URL.
     */
    public function frontendAcceptUrl(): string
    {
        return rtrim(config('app.frontend_url'), '/').'/invitations/accept?'.http_build_query([
            'url' => $this->signedAcceptUrl(),
        ]);
    }
}
