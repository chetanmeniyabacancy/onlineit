<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ClaudeService;
use App\Services\GitHubService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClaudeController extends Controller
{
    public function __construct(
        private readonly GitHubService $gitHubService,
        private readonly ClaudeService $claudeService
    ) {
    }

    public function prompt(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'prompt' => ['required', 'string'],
            'file_path' => ['required', 'string', 'max:500'],
            'page_url' => ['required', 'url'],
            'commit_message' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();

        if (! $user->selected_repo_full_name || ! $user->selected_repo_branch) {
            return response()->json([
                'message' => 'No repository selected.',
            ], 422);
        }

        $file = $this->gitHubService->getFile(
            $user,
            $user->selected_repo_full_name,
            $validated['file_path'],
            $user->selected_repo_branch
        );

        $newContent = $this->claudeService->rewriteFile(
            $validated['file_path'],
            $file['content'],
            $validated['prompt'],
            $validated['page_url']
        );

        $result = $this->gitHubService->putFile(
            $user,
            $user->selected_repo_full_name,
            $validated['file_path'],
            $newContent,
            $validated['commit_message'] ?: 'feat(ai): apply website update from prompt',
            $user->selected_repo_branch
        );

        return response()->json([
            'message' => 'Claude update committed.',
            'data' => [
                'commit_sha' => $result['commit']['sha'] ?? null,
                'commit_url' => $result['commit']['html_url'] ?? null,
            ],
        ]);
    }
}
