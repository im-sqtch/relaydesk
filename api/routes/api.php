<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\CurrentUserController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Workspaces\SwitchWorkspaceController;
use App\Http\Controllers\Workspaces\WorkspaceController;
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

    Route::apiResource('workspaces', WorkspaceController::class)->only(['index', 'store']);
    Route::put('workspaces/{workspace}/switch', SwitchWorkspaceController::class)->name('workspaces.switch');
});
