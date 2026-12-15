<?php

namespace App\Actions\Tickets;

use App\Enums\TicketPriority;
use App\Models\Contact;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;

class OpenTicket
{
    /**
     * Open a ticket with the next number of the workspace (#1, #2, ...).
     */
    public function handle(
        Workspace $workspace,
        Contact $contact,
        string $subject,
        TicketPriority $priority = TicketPriority::Normal,
        ?User $assignee = null,
        string $channel = 'web',
    ): Ticket {
        return DB::transaction(function () use ($workspace, $contact, $subject, $priority, $assignee, $channel) {
            // Lock the workspace row so concurrent tickets never get the same number.
            $sequence = Workspace::query()->lockForUpdate()->whereKey($workspace->getKey())->value('ticket_sequence') + 1;
            Workspace::query()->whereKey($workspace->getKey())->update(['ticket_sequence' => $sequence]);

            $ticket = new Ticket([
                'subject' => $subject,
                'priority' => $priority,
                'channel' => $channel,
            ]);
            $ticket->number = $sequence;
            $ticket->workspace()->associate($workspace);
            $ticket->contact()->associate($contact);
            $ticket->assignee()->associate($assignee);
            $ticket->save();

            return $ticket;
        });
    }
}
