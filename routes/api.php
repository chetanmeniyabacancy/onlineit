<?php

use App\Http\Controllers\Api\ClaudeController;
use App\Http\Controllers\Api\PipelineController;
use App\Http\Controllers\Api\RepositoryController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/repos', [RepositoryController::class, 'index']);
    Route::post('/repos/select', [RepositoryController::class, 'select']);
    Route::post('/pipeline/sync', [PipelineController::class, 'sync']);
    Route::post('/claude/prompt', [ClaudeController::class, 'prompt']);
});
