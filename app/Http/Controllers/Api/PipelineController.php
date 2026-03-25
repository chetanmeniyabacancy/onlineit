<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\GitHubService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PipelineController extends Controller
{
    public function __construct(private readonly GitHubService $gitHubService)
    {
    }

    public function sync(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->selected_repo_full_name || ! $user->selected_repo_branch) {
            return response()->json([
                'message' => 'No repository selected.',
            ], 422);
        }

        if (! $user->staging_branch || ! $user->production_branch) {
            return response()->json([
                'message' => 'Staging and production branches are required.',
            ], 422);
        }

        $result = $this->gitHubService->upsertWorkflow(
            $user,
            $user->selected_repo_full_name,
            $user->selected_repo_branch,
            $user->staging_branch,
            $user->production_branch
        );

        return response()->json([
            'message' => 'Pipeline workflow synced.',
            'data' => [
                'commit_sha' => $result['commit']['sha'] ?? null,
            ],
        ]);
    }
}
