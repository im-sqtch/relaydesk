<?php

namespace App\Http\Controllers\Workspaces;

use App\Http\Controllers\Controller;
use App\Http\Resources\WorkspaceResource;
use App\Models\Workspace;
use Illuminate\Http\Request;

class SwitchWorkspaceController extends Controller
{
    /**
     * Set the workspace the user is working in. Only members can switch to it.
     */
    public function __invoke(Request $request, Workspace $workspace): WorkspaceResource
    {
        abort_unless($workspace->hasMember($request->user()), 404);

        $request->user()->switchWorkspace($workspace);

        return WorkspaceResource::make($workspace);
    }
}
