<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Workspaces\CreateWorkspace;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RegisteredUserController extends Controller
{
    /**
     * Create an account with its first workspace and start an authenticated SPA session.
     */
    public function store(RegisterRequest $request, CreateWorkspace $createWorkspace): JsonResponse
    {
        $user = DB::transaction(function () use ($request, $createWorkspace) {
            $user = User::create($request->safe()->only(['name', 'email', 'password']));

            $createWorkspace->handle($user, $request->validated('workspace_name'));

            return $user;
        });

        event(new Registered($user));

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return UserResource::make($user->load('currentWorkspace'))
            ->response()
            ->setStatusCode(201);
    }
}
