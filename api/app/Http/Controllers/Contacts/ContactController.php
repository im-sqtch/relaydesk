<?php

namespace App\Http\Controllers\Contacts;

use App\Http\Controllers\Controller;
use App\Http\Requests\Contacts\ContactRequest;
use App\Http\Resources\ContactResource;
use App\Models\Contact;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Contacts of the current workspace (tenant-scoped by BelongsToWorkspace).
 */
class ContactController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Contact::class);

        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $contacts = Contact::query()
            ->search($request->query('q'))
            ->orderBy('name')
            ->paginate($request->integer('per_page', 25))
            ->withQueryString();

        return ContactResource::collection($contacts);
    }

    public function store(ContactRequest $request): JsonResponse
    {
        Gate::authorize('create', Contact::class);

        $contact = Contact::create($request->validated());

        return ContactResource::make($contact)->response()->setStatusCode(201);
    }

    public function show(Contact $contact): ContactResource
    {
        Gate::authorize('view', $contact);

        return ContactResource::make($contact);
    }

    public function update(ContactRequest $request, Contact $contact): ContactResource
    {
        Gate::authorize('update', $contact);

        $contact->update($request->validated());

        return ContactResource::make($contact);
    }

    public function destroy(Contact $contact): Response
    {
        Gate::authorize('delete', $contact);

        $contact->delete();

        return response()->noContent();
    }
}
