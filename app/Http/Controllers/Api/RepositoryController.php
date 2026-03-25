<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\GitHubService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class RepositoryController extends Controller
{
    public function __construct(private readonly GitHubService $gitHubService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $repositories = $this->gitHubService->listRepositories($request->user());

        return response()->json([
            'data' => $repositories,
        ]);
    }

    public function select(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
        ]);

        $repo = $this->gitHubService->getRepository($request->user(), $validated['full_name']);

        $request->user()->forceFill([
            'selected_repo_full_name' => $repo['full_name'],
            'selected_repo_branch' => $repo['default_branch'],
        ])->save();

        return response()->json([
            'message' => 'Repository selected.',
            'data' => [
                'full_name' => $repo['full_name'],
                'default_branch' => $repo['default_branch'],
            ],
        ]);
    }
}
