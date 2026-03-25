<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class GitHubService
{
    private function client(User $user): PendingRequest
    {
        if (! $user->github_token) {
            throw new RuntimeException('GitHub token is missing. Login again with GitHub.');
        }

        return Http::baseUrl('https://api.github.com')
            ->acceptJson()
            ->withToken($user->github_token)
            ->withHeaders([
                'X-GitHub-Api-Version' => '2022-11-28',
                'User-Agent' => config('app.name', 'Laravel'),
            ]);
    }

    public function listRepositories(User $user): array
    {
        $response = $this->client($user)->get('/user/repos', [
            'per_page' => 100,
            'sort' => 'updated',
        ])->throw();

        return collect($response->json())
            ->map(fn (array $repo) => [
                'id' => $repo['id'],
                'name' => $repo['name'],
                'full_name' => $repo['full_name'],
                'private' => $repo['private'],
                'default_branch' => $repo['default_branch'],
                'html_url' => $repo['html_url'],
            ])->all();
    }

    public function getRepository(User $user, string $fullName): array
    {
        return $this->client($user)
            ->get('/repos/'.$this->encodeFullName($fullName))
            ->throw()
            ->json();
    }

    public function listBranches(User $user, string $fullName): array
    {
        $endpoint = '/repos/'.$this->encodeFullName($fullName).'/branches';

        if ($user->github_token) {
            $response = $this->client($user)
                ->get($endpoint, ['per_page' => 100]);

            if ($response->successful()) {
                return collect($response->json())
                    ->map(fn (array $branch) => ['name' => $branch['name']])
                    ->values()
                    ->all();
            }
        }

        // Fallback for public repositories when user token is unavailable.
        $response = Http::baseUrl('https://api.github.com')
            ->acceptJson()
            ->withHeaders([
                'X-GitHub-Api-Version' => '2022-11-28',
                'User-Agent' => config('app.name', 'Laravel'),
            ])
            ->get($endpoint, ['per_page' => 100])
            ->throw();

        return collect($response->json())
            ->map(fn (array $branch) => [
                'name' => $branch['name'],
            ])
            ->values()
            ->all();
    }

    public function upsertWorkflow(
        User $user,
        string $fullName,
        string $branch,
        string $stagingBranch,
        string $productionBranch
    ): array
    {
        $path = '.github/workflows/ai-website-edit.yml';
        $workflowTemplate = <<<'YAML'
name: AI Website Edit Pipeline

on:
  push:
    branches:
      - __STAGING_BRANCH__
      - __PRODUCTION_BRANCH__
  workflow_dispatch:

jobs:
  validate:
    runs-on: ubuntu-latest
    steps:
      - name: Checkout
        uses: actions/checkout@v4
      - name: Setup Node
        uses: actions/setup-node@v4
        with:
          node-version: 20
      - name: Install deps
        run: |
          if [ -f package-lock.json ]; then npm ci;
          elif [ -f yarn.lock ]; then yarn install --frozen-lockfile;
          else echo "No JS lockfile found, skipping install"; fi
      - name: Build
        run: |
          if [ -f package.json ]; then npm run build || yarn build;
          else echo "No package.json found, skipping build"; fi

  deploy-staging:
    if: github.ref_name == '__STAGING_BRANCH__'
    runs-on: ubuntu-latest
    needs: validate
    steps:
      - name: Deploy staging
        run: |
          echo "Deploying STAGING for branch __STAGING_BRANCH__"
          echo "Set STAGING_DEPLOY_CMD secret in GitHub to run your real deploy command."
          if [ -n "${{ secrets.STAGING_DEPLOY_CMD }}" ]; then
            bash -lc "${{ secrets.STAGING_DEPLOY_CMD }}"
          fi

  deploy-production:
    if: github.ref_name == '__PRODUCTION_BRANCH__'
    runs-on: ubuntu-latest
    needs: validate
    steps:
      - name: Deploy production
        run: |
          echo "Deploying PRODUCTION for branch __PRODUCTION_BRANCH__"
          echo "Set PRODUCTION_DEPLOY_CMD secret in GitHub to run your real deploy command."
          if [ -n "${{ secrets.PRODUCTION_DEPLOY_CMD }}" ]; then
            bash -lc "${{ secrets.PRODUCTION_DEPLOY_CMD }}"
          fi
YAML;

        $workflow = str_replace(
            ['__STAGING_BRANCH__', '__PRODUCTION_BRANCH__'],
            [$stagingBranch, $productionBranch],
            $workflowTemplate
        );

        return $this->putFile(
            $user,
            $fullName,
            $path,
            $workflow,
            'chore(ci): add AI website edit workflow',
            $branch
        );
    }

    public function getFile(User $user, string $fullName, string $path, string $branch): array
    {
        $response = $this->client($user)
            ->get('/repos/'.$this->encodeFullName($fullName).'/contents/'.$this->encodePath($path), [
                'ref' => $branch,
            ])
            ->throw()
            ->json();

        $decoded = base64_decode((string) ($response['content'] ?? ''), true);

        if ($decoded === false) {
            throw new RuntimeException('Unable to decode repository file content.');
        }

        return [
            'sha' => $response['sha'] ?? null,
            'content' => $decoded,
        ];
    }

    public function putFile(
        User $user,
        string $fullName,
        string $path,
        string $content,
        string $message,
        string $branch
    ): array {
        $sha = null;

        $existing = $this->client($user)
            ->get('/repos/'.$this->encodeFullName($fullName).'/contents/'.$this->encodePath($path), [
                'ref' => $branch,
            ]);

        if ($existing->successful()) {
            $sha = $existing->json('sha');
        }

        $payload = [
            'message' => $message,
            'content' => base64_encode($content),
            'branch' => $branch,
        ];

        if ($sha) {
            $payload['sha'] = $sha;
        }

        return $this->client($user)
            ->put('/repos/'.$this->encodeFullName($fullName).'/contents/'.$this->encodePath($path), $payload)
            ->throw()
            ->json();
    }

    private function encodeFullName(string $fullName): string
    {
        return Str::of($fullName)->explode('/')->map(fn (string $segment) => rawurlencode($segment))->implode('/');
    }

    private function encodePath(string $path): string
    {
        return Str::of($path)->explode('/')->map(fn (string $segment) => rawurlencode($segment))->implode('/');
    }
}
