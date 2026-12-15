<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Open = 'open';
    case Pending = 'pending';
    case Solved = 'solved';
    case Closed = 'closed';

    /**
     * Open and pending tickets still need attention from the team.
     */
    public function isActive(): bool
    {
        return in_array($this, [self::Open, self::Pending], true);
    }
}
