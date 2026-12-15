<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\CurrentUserController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Contacts\ContactController;
use App\Http\Controllers\Invitations\AcceptInvitationController;
use App\Http\Controllers\Invitations\InvitationController;
use App\Http\Controllers\Tickets\TicketController;
use App\Http\Controllers\Tickets\TicketMessageController;
use App\Http\Controllers\Workspaces\CurrentWorkspaceController;
use App\Http\Controllers\Workspaces\SwitchWorkspaceController;
use App\Http\Controllers\Workspaces\WorkspaceController;
use App\Http\Controllers\Workspaces\WorkspaceMemberController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::post('register', [RegisteredUserController::class, 'store'])
            ->middleware('throttle:6,1')
            ->name('auth.register');

        Route::post('login', [AuthenticatedSessionController::class, 'store'])
            ->name('auth.login');
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
            ->name('auth.logout');
    });
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('user', CurrentUserController::class)->name('user.current');

    Route::apiResource('workspaces', WorkspaceController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::put('workspaces/{workspace}/switch', SwitchWorkspaceController::class)->name('workspaces.switch');

    Route::get('workspaces/{workspace}/members', [WorkspaceMemberController::class, 'index'])->name('workspaces.members.index');
    Route::patch('workspaces/{workspace}/members/{member}', [WorkspaceMemberController::class, 'update'])->name('workspaces.members.update');
    Route::delete('workspaces/{workspace}/members/{member}', [WorkspaceMemberController::class, 'destroy'])->name('workspaces.members.destroy');

    Route::post('invitations/{invitation}/accept', AcceptInvitationController::class)
        ->middleware('signed')
        ->name('invitations.accept');

    // Tenant routes: everything inside runs in the resolved workspace.
    Route::middleware('workspace')->group(function () {
        Route::get('workspace', CurrentWorkspaceController::class)->name('workspace.current');

        Route::get('workspace/invitations', [InvitationController::class, 'index'])->name('invitations.index');
        Route::post('workspace/invitations', [InvitationController::class, 'store'])
            ->middleware('throttle:20,1')
            ->name('invitations.store');
        Route::delete('workspace/invitations/{invitation}', [InvitationController::class, 'destroy'])->name('invitations.destroy');

        Route::apiResource('contacts', ContactController::class);
        Route::apiResource('tickets', TicketController::class)->except('destroy');
        Route::get('tickets/{ticket}/messages', [TicketMessageController::class, 'index'])->name('tickets.messages.index');
        Route::post('tickets/{ticket}/messages', [TicketMessageController::class, 'store'])->name('tickets.messages.store');
    });
});
