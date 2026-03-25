<?php

use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Auth\GitHubAuthController;
use App\Http\Controllers\Auth\MainAuthController;
use App\Http\Controllers\BuildController;
use App\Http\Controllers\ProjectController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'))->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [MainAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [MainAuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [MainAuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [MainAuthController::class, 'register'])->name('register.attempt');
    Route::get('/auth/github/redirect', [GitHubAuthController::class, 'redirect'])->name('auth.github.redirect');
    Route::get('/auth/github/callback', [GitHubAuthController::class, 'callback'])->name('auth.github.callback');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/branches', [ProjectController::class, 'branches'])->name('projects.branches');
    Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::get('/projects/{project}/edit', [ProjectController::class, 'edit'])->name('projects.edit');
    Route::put('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
    Route::post('/projects/{project}/assign', [ProjectController::class, 'assignUser'])->name('projects.assign');

    Route::post('/projects/{project}/builds/trigger', [BuildController::class, 'trigger'])->name('builds.trigger');
    Route::post('/projects/{project}/builds/{build}/refresh', [BuildController::class, 'refresh'])->name('builds.refresh');

    Route::get('/admin/users', [UserManagementController::class, 'index'])->name('admin.users.index');
    Route::post('/admin/users', [UserManagementController::class, 'store'])->name('admin.users.store');
    Route::patch('/admin/users/{user}/role', [UserManagementController::class, 'updateRole'])->name('admin.users.role');

    Route::post('/logout', [MainAuthController::class, 'logout'])->name('logout');
});
