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
use Illuminate\Support\Facades\Gate;

class WorkspaceMemberController extends Controller
{
    public function index(Request $request, Workspace $workspace): AnonymousResourceCollection
    {
        Gate::authorize('view', $workspace);

        $members = $workspace->members()
            ->orderBy('users.name')
            ->get();

        return MemberResource::collection($members);
    }

    public function update(UpdateMemberRoleRequest $request, Workspace $workspace, User $member): MemberResource
    {
        Gate::authorize('updateMember', [$workspace, $member, $request->role()]);

        $workspace->members()->updateExistingPivot($member->getKey(), [
            'role' => $request->role()->value,
        ]);

        return MemberResource::make($workspace->members()->findOrFail($member->getKey()));
    }

    public function destroy(Request $request, Workspace $workspace, User $member): Response
    {
        Gate::authorize('removeMember', [$workspace, $member]);

        $workspace->members()->detach($member->getKey());

        if ($member->current_workspace_id === $workspace->getKey()) {
            $member->currentWorkspace()->dissociate()->save();
        }

        return response()->noContent();
    }
}
