<?php

namespace App\Http\Controllers\Tickets;

use App\Actions\Tickets\OpenTicket;
use App\Enums\TicketPriority;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tickets\StoreTicketRequest;
use App\Http\Requests\Tickets\UpdateTicketRequest;
use App\Http\Resources\TicketResource;
use App\Models\Contact;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * Tickets of the current workspace. Filtering and tags arrive in a later step.
 */
class TicketController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Ticket::class);

        $tickets = Ticket::query()
            ->with(['contact', 'assignee'])
            ->latest()
            ->paginate(25);

        return TicketResource::collection($tickets);
    }

    public function store(StoreTicketRequest $request, OpenTicket $openTicket, CurrentWorkspace $currentWorkspace): JsonResponse
    {
        Gate::authorize('create', Ticket::class);

        $ticket = $openTicket->handle(
            $currentWorkspace->getOrFail(),
            Contact::query()->where('public_id', $request->validated('contact_id'))->firstOrFail(),
            $request->validated('subject'),
            TicketPriority::from($request->validated('priority', TicketPriority::Normal->value)),
            $request->filled('assignee_id') ? User::find($request->validated('assignee_id')) : null,
        );

        return TicketResource::make($ticket->load(['contact', 'assignee']))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Ticket $ticket): TicketResource
    {
        Gate::authorize('view', $ticket);

        return TicketResource::make($ticket->load(['contact', 'assignee']));
    }

    public function update(UpdateTicketRequest $request, Ticket $ticket): TicketResource
    {
        Gate::authorize('update', $ticket);

        $ticket->fill($request->safe()->except('assignee_id'));

        if ($request->has('assignee_id')) {
            $ticket->assignee()->associate($request->validated('assignee_id'));
        }

        $ticket->save();

        return TicketResource::make($ticket->load(['contact', 'assignee']));
    }
}
