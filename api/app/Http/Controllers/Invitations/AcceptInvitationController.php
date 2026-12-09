<?php

namespace App\Http\Controllers\Invitations;

use App\Actions\Workspaces\AcceptInvitation;
use App\Http\Controllers\Controller;
use App\Http\Resources\WorkspaceResource;
use App\Models\WorkspaceInvitation;
use Illuminate\Http\Request;

class AcceptInvitationController extends Controller
{
    /**
     * Called by the SPA with the signed URL from the email. The `signed` middleware
     * rejects links that were tampered with or have expired.
     */
    public function __invoke(Request $request, WorkspaceInvitation $invitation, AcceptInvitation $acceptInvitation): WorkspaceResource
    {
        $workspace = $acceptInvitation->handle($invitation, $request->user());

        return WorkspaceResource::make($workspace);
    }
}
