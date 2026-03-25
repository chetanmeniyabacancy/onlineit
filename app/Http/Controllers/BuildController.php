<?php

namespace App\Http\Controllers;

use App\Models\Build;
use App\Models\Project;
use App\Services\JenkinsService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Throwable;

class BuildController extends Controller
{
    public function __construct(private readonly JenkinsService $jenkinsService)
    {
    }

    public function trigger(Request $request, Project $project): RedirectResponse
    {
        abort_unless($request->user()->canTriggerBuild($project), 403);

        $validated = $request->validate([
            'environment' => ['required', 'string', 'max:80'],
        ]);

        $environment = $validated['environment'];
        $jobName = $this->resolveJobName($project, $environment);
        $envConfig = $this->resolveEnvironmentConfig($project, $environment);

        try {
            // Ensure Jenkins job exists before trigger.
            $pipelineScript = $this->buildJenkinsPipelineScript(
                $project->repository_full_name,
                $envConfig['branch'] ?? $environment,
                $envConfig['deploy_command'] ?? null,
                $envConfig['server_path'] ?? null
            );
            $this->jenkinsService->createOrUpdatePipelineJob($jobName, $pipelineScript);

            $jobInfo = $this->jenkinsService->getJobInfo($jobName);
            $nextBuild = (int) ($jobInfo['nextBuildNumber'] ?? 0);
            $this->jenkinsService->triggerBuild($jobName);

            Build::create([
                'project_id' => $project->id,
                'triggered_by' => $request->user()->id,
                'environment' => $environment,
                'status' => 'queued',
                'jenkins_job' => $jobName,
                'jenkins_build_number' => $nextBuild > 0 ? $nextBuild : null,
                'jenkins_url' => rtrim((string) config('services.jenkins.url'), '/').'/job/'.rawurlencode($jobName).'/'.($nextBuild > 0 ? $nextBuild.'/' : ''),
            ]);
        } catch (Throwable $exception) {
            return back()->with('status', 'Failed to trigger build: '.$exception->getMessage());
        }

        return back()->with('status', 'Build triggered for '.$environment.'.');
    }

    public function refresh(Request $request, Project $project, Build $build): RedirectResponse
    {
        abort_unless($request->user()->canAccessProject($project), 403);
        abort_unless($build->project_id === $project->id, 404);

        if (! $build->jenkins_job || ! $build->jenkins_build_number) {
            return back()->with('status', 'Build is missing Jenkins reference.');
        }

        try {
            $data = $this->jenkinsService->getBuildInfo($build->jenkins_job, (int) $build->jenkins_build_number);
            $console = $this->jenkinsService->getBuildConsole($build->jenkins_job, (int) $build->jenkins_build_number);

            $status = 'queued';
            if (($data['building'] ?? false) === true) {
                $status = 'running';
            } elseif (($data['result'] ?? null) === 'SUCCESS') {
                $status = 'success';
            } elseif (($data['result'] ?? null) === 'FAILURE') {
                $status = 'failed';
            } elseif (($data['result'] ?? null) === 'ABORTED') {
                $status = 'aborted';
            }

            $build->update([
                'status' => $status,
                'jenkins_url' => $data['url'] ?? $build->jenkins_url,
                'console_output' => $console,
            ]);
        } catch (Throwable $exception) {
            return back()->with('status', 'Failed to refresh build: '.$exception->getMessage());
        }

        return back()->with('status', 'Build refreshed.');
    }

    private function resolveJobName(Project $project, string $environment): string
    {
        $env = collect($project->effectiveEnvironments())->first(
            fn (array $item) => ($item['name'] ?? null) === $environment
        );

        if ($env && ! empty($env['jenkins_job'])) {
            return (string) $env['jenkins_job'];
        }

        $base = $this->jenkinsService->sanitizeJobName($project->repository_full_name ?: $project->slug);

        return $base.'-'.$environment;
    }

    private function resolveEnvironmentConfig(Project $project, string $environment): array
    {
        return collect($project->effectiveEnvironments())->first(
            fn (array $item) => ($item['name'] ?? null) === $environment
        ) ?: [
            'name' => $environment,
            'branch' => $environment,
            'deploy_command' => null,
            'server_path' => null,
        ];
    }

    private function buildJenkinsPipelineScript(
        ?string $repositoryFullName,
        string $branch,
        ?string $deployCommand,
        ?string $serverPath
    ): string {
        $repoUrl = $repositoryFullName ? "https://github.com/{$repositoryFullName}.git" : '';
        $escapedDeploy = $deployCommand ? str_replace("'", "'\"'\"'", $deployCommand) : null;
        $escapedPath = $serverPath ? str_replace("'", "'\"'\"'", $serverPath) : null;

        $deployBlock = '';
        $installAndBuildStages = <<<'GROOVY'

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
GROOVY;

        if ($escapedDeploy) {
            // When explicit deploy command is provided, trust that flow and skip workspace install/build.
            $installAndBuildStages = '';
            $deployBlock = <<<GROOVY

    stage('Deploy') {
      steps {
        sh '''
          set -e
          {$escapedDeploy}
          if [ -d storage ] && [ -d bootstrap/cache ]; then
            chgrp -R bacancy storage bootstrap/cache || true
            chmod -R g+rwX storage bootstrap/cache || true
            find storage bootstrap/cache -type d -exec chmod g+s {} ';' || true
          fi
        '''
      }
    }
GROOVY;
        } elseif ($escapedPath) {
            $deployBlock = <<<GROOVY

    stage('Deploy') {
      steps {
        sh '''
          set -e
          mkdir -p '{$escapedPath}'
          echo "Workspace commit: $(git rev-parse --short HEAD)"
          if command -v rsync >/dev/null 2>&1; then
            rsync -a --delete \
              --exclude='.git/' \
              --exclude='.env' \
              --exclude='storage/' \
              --exclude='bootstrap/cache/' \
              ./ '{$escapedPath}/'
          else
            echo "rsync not found, using cp fallback"
            cp -a . '{$escapedPath}/'
          fi
          cd '{$escapedPath}'
          /opt/lampp/bin/php /usr/bin/composer install --no-interaction --prefer-dist
          /opt/lampp/bin/php artisan migrate --force
          /opt/lampp/bin/php artisan optimize:clear
          if [ -d storage ] && [ -d bootstrap/cache ]; then
            chgrp -R bacancy storage bootstrap/cache || true
            chmod -R g+rwX storage bootstrap/cache || true
            find storage bootstrap/cache -type d -exec chmod g+s {} ';' || true
          fi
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
    stage('Runtime Check') {
      steps {
        sh 'node -v && npm -v'
      }
    }
    stage('Checkout') {
      steps {
        git branch: '{$branch}', url: '{$repoUrl}'
      }
    }{$installAndBuildStages}{$deployBlock}
  }
}
GROOVY;
    }
}
