<?php

namespace App\Actions\Tickets;

use App\Enums\MessageType;
use App\Enums\TicketStatus;
use App\Models\Contact;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PostTicketMessage
{
    /**
     * Add a message from a team member (reply or internal note).
     */
    public function fromAgent(Ticket $ticket, User $agent, string $body, MessageType $type): TicketMessage
    {
        return DB::transaction(function () use ($ticket, $agent, $body, $type) {
            $message = $this->newMessage($ticket, $body, $type);
            $message->user()->associate($agent);
            $message->save();

            // Notes are internal: they don't answer the customer or move the ticket.
            if ($type === MessageType::Reply) {
                $ticket->first_response_at ??= $message->created_at;

                // A reply means the team is now waiting on the customer.
                if ($ticket->status === TicketStatus::Open) {
                    $ticket->status = TicketStatus::Pending;
                }

                $ticket->save();
            }

            return $message;
        });
    }

    /**
     * Add a message from the customer. Used by the inbound channels (email, WhatsApp, widget).
     */
    public function fromCustomer(Ticket $ticket, Contact $contact, string $body): TicketMessage
    {
        return DB::transaction(function () use ($ticket, $contact, $body) {
            $message = $this->newMessage($ticket, $body, MessageType::Reply);
            $message->contact()->associate($contact);
            $message->save();

            // A customer answer puts the ticket back in the team's queue, even if it was solved.
            if ($ticket->status !== TicketStatus::Open) {
                $ticket->status = TicketStatus::Open;
                $ticket->save();
            }

            $contact->forceFill(['last_seen_at' => now()])->save();

            return $message;
        });
    }

    private function newMessage(Ticket $ticket, string $body, MessageType $type): TicketMessage
    {
        $message = new TicketMessage(['type' => $type, 'body' => $body]);
        $message->workspace_id = $ticket->workspace_id;
        $message->ticket()->associate($ticket);

        return $message;
    }
}
