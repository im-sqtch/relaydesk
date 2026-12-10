<?php

namespace App\Http\Controllers\Workspaces;

use App\Http\Controllers\Controller;
use App\Http\Resources\WorkspaceResource;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SwitchWorkspaceController extends Controller
{
    /**
     * Set the workspace the user is working in. Only members can switch to it.
     */
    public function __invoke(Request $request, Workspace $workspace): WorkspaceResource
    {
        Gate::authorize('view', $workspace);

        $request->user()->switchWorkspace($workspace);

        return WorkspaceResource::make($workspace);
    }
}
