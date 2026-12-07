<?php

namespace App\Http\Controllers\Workspaces;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workspaces\UpdateMemberRoleRequest;
use App\Http\Resources\MemberResource;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class WorkspaceMemberController extends Controller
{
    public function index(Request $request, Workspace $workspace): AnonymousResourceCollection
    {
        abort_unless($workspace->hasMember($request->user()), 404);

        $members = $workspace->members()
            ->orderBy('users.name')
            ->get();

        return MemberResource::collection($members);
    }

    public function update(UpdateMemberRoleRequest $request, Workspace $workspace, User $member): MemberResource
    {
        $this->ensureCanManage($request, $workspace);
        $this->ensureIsManageableMember($workspace, $member);

        $workspace->members()->updateExistingPivot($member->getKey(), [
            'role' => $request->role()->value,
        ]);

        return MemberResource::make($workspace->members()->findOrFail($member->getKey()));
    }

    public function destroy(Request $request, Workspace $workspace, User $member): Response
    {
        $this->ensureCanManage($request, $workspace);
        $this->ensureIsManageableMember($workspace, $member);

        $workspace->members()->detach($member->getKey());

        if ($member->current_workspace_id === $workspace->getKey()) {
            $member->currentWorkspace()->dissociate()->save();
        }

        return response()->noContent();
    }

    private function ensureCanManage(Request $request, Workspace $workspace): void
    {
        $role = $workspace->roleOf($request->user());

        abort_if($role === null, 404);
        abort_unless($role->canManageMembers(), 403, 'Only owners and admins can manage members.');
    }

    /**
     * The owner can't be demoted or removed: ownership changes only by transfer.
     */
    private function ensureIsManageableMember(Workspace $workspace, User $member): void
    {
        abort_unless($workspace->hasMember($member), 404);

        if ($workspace->isOwnedBy($member)) {
            throw ValidationException::withMessages([
                'member' => 'The workspace owner cannot be changed or removed.',
            ]);
        }
    }
}
