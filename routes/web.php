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
    Route::get('/projects/{project}/editor', [ProjectController::class, 'editor'])->name('projects.editor');
    Route::get('/projects/{project}/editor/tree', [ProjectController::class, 'editorTree'])->name('projects.editor.tree');
    Route::get('/projects/{project}/editor/file', [ProjectController::class, 'editorFile'])->name('projects.editor.file');
    Route::post('/projects/{project}/editor/save', [ProjectController::class, 'editorSave'])->name('projects.editor.save');
    Route::post('/projects/{project}/editor/commit', [ProjectController::class, 'editorCommit'])->name('projects.editor.commit');
    Route::post('/projects/{project}/editor/git-stage', [ProjectController::class, 'editorGitStage'])->name('projects.editor.git-stage');
    Route::post('/projects/{project}/editor/push', [ProjectController::class, 'editorPush'])->name('projects.editor.push');
    Route::get('/projects/{project}/edit', [ProjectController::class, 'edit'])->name('projects.edit');
    Route::put('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
    Route::post('/projects/{project}/assign', [ProjectController::class, 'assignUser'])->name('projects.assign');
    Route::post('/projects/{project}/render-service', [ProjectController::class, 'createRenderService'])->name('projects.render-service.create');

    Route::post('/projects/{project}/builds/trigger', [BuildController::class, 'trigger'])->name('builds.trigger');
    Route::post('/projects/{project}/builds/{build}/refresh', [BuildController::class, 'refresh'])->name('builds.refresh');
    Route::get('/projects/{project}/builds/{build}/console', [BuildController::class, 'console'])->name('builds.console');

    Route::get('/admin/users', [UserManagementController::class, 'index'])->name('admin.users.index');
    Route::post('/admin/users', [UserManagementController::class, 'store'])->name('admin.users.store');
    Route::patch('/admin/users/{user}/role', [UserManagementController::class, 'updateRole'])->name('admin.users.role');

    Route::post('/logout', [MainAuthController::class, 'logout'])->name('logout');
});
