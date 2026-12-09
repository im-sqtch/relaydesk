<?php

namespace App\Http\Controllers\Invitations;

use App\Actions\Workspaces\InviteMember;
use App\Http\Controllers\Controller;
use App\Http\Requests\Invitations\StoreInvitationRequest;
use App\Http\Resources\InvitationResource;
use App\Models\WorkspaceInvitation;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Invitations of the current workspace. Route model binding is tenant-scoped,
 * so an invitation from another workspace resolves to 404.
 */
class InvitationController extends Controller
{
    public function __construct(private readonly CurrentWorkspace $currentWorkspace) {}

    public function index(): AnonymousResourceCollection
    {
        $this->ensureCanManage();

        $invitations = WorkspaceInvitation::query()
            ->pending()
            ->with('invitedBy')
            ->latest()
            ->get();

        return InvitationResource::collection($invitations);
    }

    public function store(StoreInvitationRequest $request, InviteMember $inviteMember): JsonResponse
    {
        $this->ensureCanManage();

        $invitation = $inviteMember->handle(
            $this->currentWorkspace->getOrFail(),
            $request->user(),
            $request->validated('email'),
            $request->role(),
        );

        return InvitationResource::make($invitation->load('invitedBy'))
            ->response()
            ->setStatusCode(201);
    }

    public function destroy(WorkspaceInvitation $invitation): Response
    {
        $this->ensureCanManage();

        $invitation->delete();

        return response()->noContent();
    }

    private function ensureCanManage(): void
    {
        abort_unless(
            $this->currentWorkspace->role()?->canManageMembers(),
            403,
            'Only owners and admins can manage invitations.',
        );
    }
}
