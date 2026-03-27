<?php

namespace App\Http\Controllers;

use App\Models\Build;
use App\Models\Project;
use App\Services\GitHubService;
use App\Services\JenkinsService;
use App\Services\RenderService;
use App\Services\VercelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class BuildController extends Controller
{
    public function __construct(
        private readonly GitHubService $gitHubService,
        private readonly JenkinsService $jenkinsService,
        private readonly RenderService $renderService,
        private readonly VercelService $vercelService
    ) {}

    public function trigger(Request $request, Project $project): RedirectResponse
    {
        abort_unless($request->user()->canTriggerBuild($project), 403);

        $validated = $request->validate([
            'environment' => ['required', 'string', 'max:80'],
        ]);

        $environment = $validated['environment'];
        $envConfig = $this->resolveEnvironmentConfig($project, $environment);
        $provider = (string) ($envConfig['deploy_provider'] ?? 'jenkins');

        try {
            if ($provider === 'vercel') {
                if (! $project->repository_full_name) {
                    return back()->with('status', 'Repository is required for Vercel deployment.');
                }

                $vercelProject = (string) (($envConfig['vercel_project_id'] ?? '') ?: config('services.vercel.project_id'));
                if ($vercelProject === '') {
                    return back()->with('status', 'Vercel project is required for Vercel deployment (set per environment or VERCEL_PROJECT_ID in .env).');
                }

                $repository = $this->gitHubService->getRepository($request->user(), $project->repository_full_name);
                $repositoryId = (int) ($repository['id'] ?? 0);
                if ($repositoryId <= 0) {
                    return back()->with('status', 'Could not resolve GitHub repository id for Vercel deployment.');
                }

                $deployment = $this->vercelService->createDeployment(
                    $project->repository_full_name,
                    $repositoryId,
                    (string) ($envConfig['branch'] ?? $environment),
                    $vercelProject,
                    $envConfig['vercel_team_id'] ?? null,
                    strcasecmp($environment, 'production') === 0 ? 'production' : 'staging'
                );

                Build::create([
                    'project_id' => $project->id,
                    'triggered_by' => $request->user()->id,
                    'environment' => $environment,
                    'provider' => 'vercel',
                    'status' => $this->mapVercelStateToBuildStatus((string) ($deployment['readyState'] ?? 'QUEUED')),
                    'external_deployment_id' => $deployment['id'] ?? null,
                    'external_project' => $vercelProject,
                    'jenkins_url' => isset($deployment['url']) ? 'https://'.$deployment['url'] : null,
                    'console_output' => json_encode($deployment, JSON_PRETTY_PRINT),
                ]);
            } elseif ($provider === 'render') {
                $renderServiceId = (string) (($envConfig['render_service_id'] ?? '') ?: config('services.render.service_id'));
                if ($renderServiceId === '') {
                    return back()->with('status', 'Render service id is required (set per environment or RENDER_SERVICE_ID in .env).');
                }

                $deploy = $this->renderService->createDeploy($renderServiceId);
                if (empty($deploy['id'])) {
                    return back()->with('status', 'Render accepted trigger but deployment id was not returned. Please click Trigger Build again.');
                }
                Build::create([
                    'project_id' => $project->id,
                    'triggered_by' => $request->user()->id,
                    'environment' => $environment,
                    'provider' => 'render',
                    'status' => $this->mapRenderStatusToBuildStatus((string) ($deploy['status'] ?? 'created')),
                    'external_deployment_id' => (string) ($deploy['id'] ?? ''),
                    'external_project' => $renderServiceId,
                    'jenkins_url' => $this->renderDeployUrl($renderServiceId, (string) ($deploy['id'] ?? '')),
                    'console_output' => json_encode($deploy, JSON_PRETTY_PRINT),
                ]);
            } else {
                $jobName = $this->resolveJobName($project, $environment);
                $serverPath = $envConfig['server_path'] ?? null;
                $deployCommand = empty($serverPath) ? ($envConfig['deploy_command'] ?? null) : null;

                // Ensure Jenkins job exists before trigger.
                $pipelineScript = $this->buildJenkinsPipelineScript(
                    $project->repository_full_name,
                    $envConfig['branch'] ?? $environment,
                    $deployCommand,
                    $serverPath
                );
                $this->jenkinsService->createOrUpdatePipelineJob($jobName, $pipelineScript);

                $jobInfo = $this->jenkinsService->getJobInfo($jobName);
                $nextBuild = (int) ($jobInfo['nextBuildNumber'] ?? 0);
                $this->jenkinsService->triggerBuild($jobName);

                Build::create([
                    'project_id' => $project->id,
                    'triggered_by' => $request->user()->id,
                    'environment' => $environment,
                    'provider' => 'jenkins',
                    'status' => 'queued',
                    'jenkins_job' => $jobName,
                    'jenkins_build_number' => $nextBuild > 0 ? $nextBuild : null,
                    'jenkins_url' => rtrim((string) config('services.jenkins.url'), '/').'/job/'.rawurlencode($jobName).'/'.($nextBuild > 0 ? $nextBuild.'/' : ''),
                ]);
            }
        } catch (Throwable $exception) {
            return back()->with('status', 'Failed to trigger build: '.$exception->getMessage());
        }

        return back()->with('status', 'Build triggered for '.$environment.'.');
    }

    public function refresh(Request $request, Project $project, Build $build): RedirectResponse
    {
        abort_unless($request->user()->canAccessProject($project), 403);
        abort_unless($build->project_id === $project->id, 404);

        try {
            if (($build->provider ?? 'jenkins') === 'vercel') {
                if (! $build->external_deployment_id) {
                    return back()->with('status', 'Build is missing Vercel deployment reference.');
                }

                $envConfig = $this->resolveEnvironmentConfig($project, $build->environment);
                $data = $this->vercelService->getDeployment(
                    $build->external_deployment_id,
                    $envConfig['vercel_team_id'] ?? null
                );

                $status = $this->mapVercelStateToBuildStatus((string) ($data['readyState'] ?? 'QUEUED'));

                $build->update([
                    'status' => $status,
                    'jenkins_url' => isset($data['url']) ? 'https://'.$data['url'] : $build->jenkins_url,
                    'console_output' => json_encode($data, JSON_PRETTY_PRINT),
                ]);
            } elseif (($build->provider ?? 'jenkins') === 'render') {
                if (! $build->external_project || ! $build->external_deployment_id) {
                    return back()->with('status', 'Build is missing Render deployment reference.');
                }

                $data = $this->renderService->getDeploy(
                    (string) $build->external_project,
                    (string) $build->external_deployment_id
                );

                $build->update([
                    'status' => $this->mapRenderStatusToBuildStatus((string) ($data['status'] ?? 'created')),
                    'jenkins_url' => $this->renderDeployUrl((string) $build->external_project, (string) ($data['id'] ?? $build->external_deployment_id)),
                    'console_output' => json_encode($data, JSON_PRETTY_PRINT),
                ]);
            } else {
                if (! $build->jenkins_job || ! $build->jenkins_build_number) {
                    return back()->with('status', 'Build is missing Jenkins reference.');
                }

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
            }
        } catch (Throwable $exception) {
            return back()->with('status', 'Failed to refresh build: '.$exception->getMessage());
        }

        return back()->with('status', 'Build refreshed.');
    }

    private function mapVercelStateToBuildStatus(string $state): string
    {
        return match (strtoupper($state)) {
            'READY' => 'success',
            'ERROR', 'CANCELED' => 'failed',
            'QUEUED' => 'queued',
            default => 'running',
        };
    }

    private function mapRenderStatusToBuildStatus(string $status): string
    {
        $normalized = strtolower($status);

        if (in_array($normalized, ['live'], true)) {
            return 'success';
        }
        if (in_array($normalized, ['build_failed', 'update_failed', 'failed', 'canceled', 'deactivated', 'suspended'], true)) {
            return 'failed';
        }
        if (in_array($normalized, ['created', 'pending'], true)) {
            return 'queued';
        }

        return 'running';
    }

    private function renderDeployUrl(string $serviceId, string $deployId): ?string
    {
        if ($serviceId === '' || $deployId === '') {
            return null;
        }

        return 'https://dashboard.render.com/web/'.rawurlencode($serviceId).'/deploys/'.rawurlencode($deployId);
    }

    public function console(Request $request, Project $project, Build $build): View
    {
        abort_unless($request->user()->canAccessProject($project), 403);
        abort_unless($build->project_id === $project->id, 404);

        return view('builds.console', [
            'project' => $project,
            'build' => $build,
            'title' => 'Console Output #'.$build->id,
        ]);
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
            'deploy_provider' => 'jenkins',
            'vercel_project_id' => null,
            'vercel_team_id' => null,
            'render_owner_id' => null,
            'render_service_id' => null,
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
