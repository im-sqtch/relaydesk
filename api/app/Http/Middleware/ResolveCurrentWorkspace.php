<?php

namespace App\Http\Middleware;

use App\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the tenant for the request: the X-Workspace header (a workspace ULID)
 * when present, otherwise the user's current workspace. The user must be a member.
 */
class ResolveCurrentWorkspace
{
    public const HEADER = 'X-Workspace';

    public function __construct(private readonly CurrentWorkspace $currentWorkspace) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_if($user === null, 401);

        $publicId = $request->header(self::HEADER);

        if ($publicId) {
            $workspace = Workspace::query()->where('public_id', $publicId)->first();
            abort_if($workspace === null, 404);
        } else {
            $workspace = $user->currentWorkspace;
            abort_if($workspace === null, 409, 'Select a workspace first.');
        }

        $role = $workspace->roleOf($user);

        // Same response for "doesn't exist" and "not a member", so ids can't be probed.
        abort_if($role === null, 404);

        $this->currentWorkspace->set($workspace, $role);

        return $next($request);
    }
}
