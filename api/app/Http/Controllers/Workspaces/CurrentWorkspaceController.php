<?php

namespace App\Http\Controllers\Workspaces;

use App\Http\Controllers\Controller;
use App\Http\Resources\WorkspaceResource;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\JsonResponse;

class CurrentWorkspaceController extends Controller
{
    public function __invoke(CurrentWorkspace $currentWorkspace): JsonResponse
    {
        return WorkspaceResource::make($currentWorkspace->getOrFail())
            ->additional(['meta' => ['role' => $currentWorkspace->role()?->value]])
            ->response();
    }
}
