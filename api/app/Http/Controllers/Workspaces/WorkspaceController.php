<?php

namespace App\Http\Controllers\Workspaces;

use App\Actions\Workspaces\CreateWorkspace;
use App\Http\Controllers\Controller;
use App\Http\Requests\Workspaces\StoreWorkspaceRequest;
use App\Http\Requests\Workspaces\UpdateWorkspaceRequest;
use App\Models\User;
use App\Models\Workspace;
use App\Http\Resources\WorkspaceResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class WorkspaceController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $workspaces = $request->user()
            ->workspaces()
            ->orderBy('workspaces.name')
            ->get();

        return WorkspaceResource::collection($workspaces);
    }

    public function store(StoreWorkspaceRequest $request, CreateWorkspace $createWorkspace): JsonResponse
    {
        $workspace = $createWorkspace->handle(
            $request->user(),
            $request->validated('name'),
            $request->validated('timezone'),
        );

        return WorkspaceResource::make($workspace)
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateWorkspaceRequest $request, Workspace $workspace): WorkspaceResource
    {
        $workspace->update($request->validated());

        return WorkspaceResource::make($workspace);
    }

    /**
     * Soft delete: data is kept and the workspace can be restored by support.
     */
    public function destroy(Workspace $workspace): Response
    {
        Gate::authorize('delete', $workspace);

        DB::transaction(function () use ($workspace) {
            User::query()
                ->where('current_workspace_id', $workspace->getKey())
                ->update(['current_workspace_id' => null]);

            $workspace->delete();
        });

        return response()->noContent();
    }
}
