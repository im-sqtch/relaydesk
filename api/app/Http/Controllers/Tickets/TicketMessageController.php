<?php

namespace App\Http\Controllers\Tickets;

use App\Actions\Tickets\PostTicketMessage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tickets\StoreTicketMessageRequest;
use App\Http\Resources\TicketMessageResource;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * The conversation of a ticket: public replies and internal notes, oldest first.
 */
class TicketMessageController extends Controller
{
    public function index(Ticket $ticket): AnonymousResourceCollection
    {
        Gate::authorize('view', $ticket);

        $messages = $ticket->messages()
            ->with(['user', 'contact'])
            ->oldest()
            ->oldest('id')
            ->get();

        return TicketMessageResource::collection($messages);
    }

    public function store(StoreTicketMessageRequest $request, Ticket $ticket, PostTicketMessage $postMessage): JsonResponse
    {
        Gate::authorize('update', $ticket);

        $message = $postMessage->fromAgent($ticket, $request->user(), $request->validated('body'), $request->type());

        return TicketMessageResource::make($message->load('user'))
            ->response()
            ->setStatusCode(201);
    }
}
