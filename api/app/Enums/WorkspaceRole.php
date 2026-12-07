<?php

namespace App\Enums;

enum WorkspaceRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Agent = 'agent';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Admin => 'Admin',
            self::Agent => 'Agent',
        };
    }

    /**
     * Owners and admins manage members, channels and settings.
     */
    public function canManageMembers(): bool
    {
        return $this !== self::Agent;
    }

    /**
     * Roles that can be given through the API. Ownership changes only by transfer.
     *
     * @return array<int, self>
     */
    public static function assignable(): array
    {
        return [self::Admin, self::Agent];
    }
}
