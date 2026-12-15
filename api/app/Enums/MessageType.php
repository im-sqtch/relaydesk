<?php

namespace App\Enums;

enum MessageType: string
{
    /** Visible to the customer; sent through the ticket's channel. */
    case Reply = 'reply';

    /** Internal note: only the team sees it, never sent to the customer. */
    case Note = 'note';
}
