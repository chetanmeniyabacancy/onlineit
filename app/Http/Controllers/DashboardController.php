<?php

namespace App\Http\Controllers;

use App\Services\GitHubService;
use App\Services\JenkinsService;
use App\Services\LocalBranchSyncService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

class DashboardController extends Controller
{
    public function __construct(
        private readonly GitHubService $gitHubService,
        private readonly JenkinsService $jenkinsService,
        private readonly LocalBranchSyncService $localBranchSyncService
    ) {}

    public function __invoke(Request $request): View
    {
        $repositories = [];
        $branches = [];
        $repoLoadError = null;
        $branchLoadError = null;

        try {
            $repositories = $this->gitHubService->listRepositories($request->user());
        } catch (Throwable $exception) {
            $repoLoadError = 'Could not load repositories from GitHub. Please reconnect GitHub.';
        }

        if ($request->user()->selected_repo_full_name) {
            try {
                $branches = $this->gitHubService->listBranches(
                    $request->user(),
                    $request->user()->selected_repo_full_name
                );
            } catch (Throwable $exception) {
                $branchLoadError = 'Could not load branches for selected repository.';
            }
        }

        return view('dashboard', [
            'user' => $request->user(),
            'repositories' => $repositories,
            'branches' => $branches,
            'repoLoadError' => $repoLoadError,
            'branchLoadError' => $branchLoadError,
            'jenkinsConfigured' => $this->jenkinsService->isConfigured(),
            'jenkinsUrl' => config('services.jenkins.url'),
        ]);
    }

    public function createToken(Request $request): RedirectResponse
    {
        $request->validate([
            'token_name' => ['required', 'string', 'max:100'],
        ]);

        $token = $request->user()->createToken($request->string('token_name'))->plainTextToken;

        return back()->with('api_token', $token);
    }

    public function selectRepository(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
        ]);

        $repo = $this->gitHubService->getRepository($request->user(), $validated['full_name']);

        $request->user()->forceFill([
            'selected_repo_full_name' => $repo['full_name'],
            'selected_repo_branch' => $repo['default_branch'],
        ])->save();

        return back()->with('status', 'Repository selected: '.$repo['full_name']);
    }

    public function saveEnvironmentBranches(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'staging_branch' => ['required', 'string', 'max:255'],
            'production_branch' => ['required', 'string', 'max:255', 'different:staging_branch'],
        ]);

        $request->user()->forceFill([
            'staging_branch' => $validated['staging_branch'],
            'production_branch' => $validated['production_branch'],
        ])->save();

        return back()->with('status', 'Branch environments saved.');
    }

    public function syncPipeline(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->selected_repo_full_name || ! $user->selected_repo_branch) {
            return back()->with('status', 'Select repository first.');
        }

        if (! $user->staging_branch || ! $user->production_branch) {
            return back()->with('status', 'Set staging and production branches first.');
        }

        $this->gitHubService->upsertWorkflow(
            $user,
            $user->selected_repo_full_name,
            $user->selected_repo_branch,
            $user->staging_branch,
            $user->production_branch
        );

        return back()->with('status', 'CI/CD workflow synced to repository.');
    }

    public function syncJenkinsPipelines(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $this->jenkinsService->isConfigured()) {
            return back()->with('jenkins_error', 'Configure Jenkins URL in .env first.');
        }

        if (! $user->selected_repo_full_name || ! $user->staging_branch || ! $user->production_branch) {
            return back()->with('jenkins_error', 'Select repository and set staging/production branches first.');
        }

        $repoUrl = 'https://github.com/'.$user->selected_repo_full_name.'.git';
        $baseJob = $this->jenkinsService->sanitizeJobName($user->selected_repo_full_name);
        $stagingJob = $baseJob.'-staging';
        $productionJob = $baseJob.'-production';

        $stagingScript = $this->buildJenkinsPipelineScript(
            $repoUrl,
            $user->staging_branch,
            $user->local_staging_path
        );
        $productionScript = $this->buildJenkinsPipelineScript(
            $repoUrl,
            $user->production_branch,
            $user->local_production_path
        );

        try {
            $this->jenkinsService->createOrUpdatePipelineJob($stagingJob, $stagingScript);
            $this->jenkinsService->createOrUpdatePipelineJob($productionJob, $productionScript);
        } catch (Throwable $exception) {
            return back()->with('jenkins_error', 'Failed to sync Jenkins jobs: '.$exception->getMessage());
        }

        return back()->with(
            'jenkins_status',
            "Jenkins pipelines synced: {$stagingJob}, {$productionJob}"
        );
    }

    public function triggerJenkinsBuild(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'environment' => ['required', 'in:staging,production'],
        ]);

        $user = $request->user();
        $baseJob = $this->jenkinsService->sanitizeJobName((string) $user->selected_repo_full_name);
        $jobName = $validated['environment'] === 'staging' ? $baseJob.'-staging' : $baseJob.'-production';

        try {
            $this->jenkinsService->triggerBuild($jobName);
        } catch (Throwable $exception) {
            return back()->with('jenkins_error', "Failed to trigger {$jobName}: ".$exception->getMessage());
        }

        return back()->with('jenkins_status', "Jenkins build triggered: {$jobName}");
    }

    public function saveLocalPaths(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'local_staging_path' => ['nullable', 'string', 'max:500'],
            'local_production_path' => ['nullable', 'string', 'max:500'],
        ]);

        $request->user()->forceFill([
            'local_staging_path' => $validated['local_staging_path'] ?: null,
            'local_production_path' => $validated['local_production_path'] ?: null,
        ])->save();

        return back()->with('local_status', 'Local deployment paths saved.');
    }

    public function syncLocalBranch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'environment' => ['required', 'in:staging,production'],
        ]);

        $user = $request->user();
        $environment = $validated['environment'];
        $path = $environment === 'staging' ? $user->local_staging_path : $user->local_production_path;
        $branch = $environment === 'staging' ? $user->staging_branch : $user->production_branch;

        if (! $path || ! $branch) {
            return back()->with('local_error', "Set {$environment} path and branch first.");
        }

        try {
            $result = $this->localBranchSyncService->sync($path, $branch);
        } catch (Throwable $exception) {
            return back()->with('local_error', $exception->getMessage());
        }

        return back()->with(
            'local_status',
            "Local {$environment} synced. Branch {$result['branch']} pulled at {$result['path']}."
        );
    }

    private function buildJenkinsPipelineScript(string $repoUrl, string $branch, ?string $localPath): string
    {
        $deployStage = '';

        if ($localPath) {
            $safePath = str_replace("'", "'\"'\"'", $localPath);
            $deployStage = <<<GROOVY

    stage('Deploy Local Path') {
      steps {
        sh '''
          set -e
          cd '{$safePath}'
          if [ ! -d .git ]; then
            echo "Target path is not a git repository: {$safePath}"
            exit 1
          fi
          git fetch origin {$branch}
          git checkout {$branch}
          git pull origin {$branch}
          if [ -f package-lock.json ]; then npm ci --no-audit --no-fund || npm install --no-audit --no-fund;
          elif [ -f yarn.lock ]; then yarn install --frozen-lockfile --non-interactive;
          else echo "No lockfile found, skipping install"; fi
          if [ -f package.json ]; then npm run build || yarn build || true; fi
        '''
      }
    }
GROOVY;
        }

        return <<<GROOVY
pipeline {
  agent any
  options {
    timeout(time: 20, unit: 'MINUTES')
  }

  stages {
    stage('Checkout') {
      steps {
        git branch: '{$branch}', url: '{$repoUrl}'
      }
    }

    stage('Install') {
      steps {
        sh '''
          if [ -f package-lock.json ]; then npm ci --no-audit --no-fund || npm install --no-audit --no-fund;
          elif [ -f yarn.lock ]; then yarn install --frozen-lockfile --non-interactive;
          else echo "No lockfile found, skipping install"; fi
        '''
      }
    }

    stage('Build') {
      steps {
        sh '''
          if [ -f package.json ]; then npm run build || yarn build;
          else echo "No package.json found, skipping build"; fi
        '''
      }
    }
{$deployStage}
  }
}
GROOVY;
    }
}
