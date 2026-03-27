<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use App\Services\GitHubService;
use App\Services\LocalGitStageService;
use App\Services\RenderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class ProjectController extends Controller
{
    public function __construct(
        private readonly GitHubService $gitHubService,
        private readonly LocalGitStageService $localGitStageService,
        private readonly RenderService $renderService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $projects = Project::query()
            ->with('owner')
            ->when(! $user->isAdmin(), function ($query) use ($user) {
                $query->where(function ($inner) use ($user) {
                    $inner->where('created_by', $user->id)
                        ->orWhereIn('id', $user->projects()->select('projects.id'));
                });
            })
            ->latest()
            ->get();

        return view('projects.index', [
            'projects' => $projects,
            'user' => $user,
        ]);
    }

    public function create(Request $request): View
    {
        abort_if($request->user()->isDeveloper(), 403);

        return view('projects.create', [
            'repositories' => $this->availableRepositories($request),
            'environmentRows' => old('environments', [[
                'name' => 'staging',
                'branch' => 'staging',
                'deploy_provider' => 'jenkins',
                'vercel_project_id' => '',
                'vercel_team_id' => '',
                'render_service_id' => '',
                'jenkins_job' => '',
                'server_host' => '',
                'server_path' => '',
                'deploy_command' => '',
            ]]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_if($request->user()->isDeveloper(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'repository_full_name' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'environments' => ['required', 'array', 'min:1'],
            'environments.*.name' => ['required', 'string', 'max:80'],
            'environments.*.branch' => ['required', 'string', 'max:255'],
            'environments.*.deploy_provider' => ['nullable', 'in:jenkins,vercel,render'],
            'environments.*.vercel_project_id' => ['nullable', 'string', 'max:255'],
            'environments.*.vercel_team_id' => ['nullable', 'string', 'max:255'],
            'environments.*.render_service_id' => ['nullable', 'string', 'max:255'],
            'environments.*.jenkins_job' => ['nullable', 'string', 'max:255'],
            'environments.*.server_host' => ['nullable', 'string', 'max:255'],
            'environments.*.server_path' => ['nullable', 'string', 'max:255'],
            'environments.*.deploy_command' => ['nullable', 'string', 'max:1000'],
        ]);

        $environments = $this->normalizeEnvironments($validated['environments']);

        $project = Project::create([
            'name' => $validated['name'],
            'repository_full_name' => $validated['repository_full_name'] ?: null,
            'description' => $validated['description'] ?? null,
            'environments' => $environments,
            'staging_branch' => $environments[0]['branch'] ?? 'staging',
            'production_branch' => $environments[1]['branch'] ?? ($environments[0]['branch'] ?? 'main'),
            'jenkins_job_staging' => $environments[0]['jenkins_job'] ?? null,
            'jenkins_job_production' => $environments[1]['jenkins_job'] ?? null,
            'slug' => Str::slug($validated['name']).'-'.Str::lower(Str::random(6)),
            'created_by' => $request->user()->id,
        ]);

        try {
            [$environments, $createdServices] = $this->createMissingRenderServices($project, $environments);
            if ($createdServices > 0) {
                $project->update(['environments' => $environments]);
            }
        } catch (Throwable $exception) {
            return redirect()->route('projects.show', $project)
                ->with('status', 'Project created. Render service setup failed: '.$exception->getMessage());
        }

        $status = 'Project created.';
        if (($createdServices ?? 0) > 0) {
            $status .= ' Render services auto-created: '.$createdServices.'.';
        }

        return redirect()->route('projects.show', $project)->with('status', $status);
    }

    public function show(Request $request, Project $project): View
    {
        abort_unless($request->user()->canAccessProject($project), 403);

        $project->load(['owner', 'users', 'builds.triggerUser']);

        return view('projects.show', [
            'project' => $project,
            'users' => User::query()->orderBy('name')->get(),
            'canManage' => $request->user()->canManageProject($project),
            'canAssign' => $request->user()->isAdmin() || ($request->user()->isStaff() && $request->user()->canAccessProject($project)),
        ]);
    }

    public function edit(Request $request, Project $project): View
    {
        abort_unless($request->user()->canManageProject($project), 403);

        return view('projects.edit', [
            'project' => $project,
            'repositories' => $this->availableRepositories($request),
            'environmentRows' => old('environments', $project->effectiveEnvironments()),
        ]);
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        abort_unless($request->user()->canManageProject($project), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'repository_full_name' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'environments' => ['required', 'array', 'min:1'],
            'environments.*.name' => ['required', 'string', 'max:80'],
            'environments.*.branch' => ['required', 'string', 'max:255'],
            'environments.*.deploy_provider' => ['nullable', 'in:jenkins,vercel,render'],
            'environments.*.vercel_project_id' => ['nullable', 'string', 'max:255'],
            'environments.*.vercel_team_id' => ['nullable', 'string', 'max:255'],
            'environments.*.render_service_id' => ['nullable', 'string', 'max:255'],
            'environments.*.jenkins_job' => ['nullable', 'string', 'max:255'],
            'environments.*.server_host' => ['nullable', 'string', 'max:255'],
            'environments.*.server_path' => ['nullable', 'string', 'max:255'],
            'environments.*.deploy_command' => ['nullable', 'string', 'max:1000'],
        ]);

        $environments = $this->normalizeEnvironments($validated['environments']);

        $project->update([
            'name' => $validated['name'],
            'repository_full_name' => $validated['repository_full_name'] ?: null,
            'description' => $validated['description'] ?? null,
            'environments' => $environments,
            'staging_branch' => $environments[0]['branch'] ?? 'staging',
            'production_branch' => $environments[1]['branch'] ?? ($environments[0]['branch'] ?? 'main'),
            'jenkins_job_staging' => $environments[0]['jenkins_job'] ?? null,
            'jenkins_job_production' => $environments[1]['jenkins_job'] ?? null,
        ]);

        try {
            [$environments, $createdServices] = $this->createMissingRenderServices($project, $environments);
            if ($createdServices > 0) {
                $project->update(['environments' => $environments]);
            }
        } catch (Throwable $exception) {
            return redirect()->route('projects.show', $project)
                ->with('status', 'Project updated. Render service setup failed: '.$exception->getMessage());
        }

        $status = 'Project updated.';
        if (($createdServices ?? 0) > 0) {
            $status .= ' Render services auto-created: '.$createdServices.'.';
        }

        return redirect()->route('projects.show', $project)->with('status', $status);
    }

    public function assignUser(Request $request, Project $project): RedirectResponse
    {
        abort_unless($request->user()->isAdmin() || ($request->user()->isStaff() && $request->user()->canAccessProject($project)), 403);

        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
        ]);

        $target = User::findOrFail($validated['user_id']);

        if (! in_array($target->role, ['staff', 'developer'], true) && ! $request->user()->isAdmin()) {
            return back()->with('status', 'Only admin can assign non-staff/developer roles.');
        }

        $project->users()->syncWithoutDetaching([
            $target->id => ['granted_by' => $request->user()->id],
        ]);

        return back()->with('status', 'User assigned to project.');
    }

    public function createRenderService(Request $request, Project $project): RedirectResponse
    {
        abort_unless($request->user()->canManageProject($project), 403);

        $validated = $request->validate([
            'environment' => ['required', 'string', 'max:80'],
        ]);

        $environmentName = $validated['environment'];
        $environments = $project->effectiveEnvironments();
        $idx = collect($environments)->search(fn (array $env) => ($env['name'] ?? null) === $environmentName);

        if ($idx === false) {
            return back()->with('status', 'Environment not found.');
        }

        $environment = $environments[$idx];
        if (($environment['deploy_provider'] ?? 'jenkins') !== 'render') {
            return back()->with('status', 'Render service can only be created for Render provider environments.');
        }

        if (! empty($environment['render_service_id'])) {
            return back()->with('status', 'Render service already set for this environment.');
        }

        if (! $project->repository_full_name) {
            return back()->with('status', 'Repository is required to create Render service.');
        }

        $ownerId = (string) config('services.render.owner_id');
        if ($ownerId === '') {
            return back()->with('status', 'RENDER_OWNER_ID is required in .env.');
        }

        $repoUrl = 'https://github.com/'.$project->repository_full_name.'.git';
        $serviceName = Str::of($project->slug.'-'.$environmentName)->lower()->replaceMatches('/[^a-z0-9-]/', '-')->value();

        try {
            $created = $this->renderService->createWebService(
                $ownerId,
                $serviceName,
                $repoUrl,
                (string) ($environment['branch'] ?? 'main'),
                (string) config('services.render.runtime', 'php'),
                (string) config('services.render.region', 'oregon'),
                (string) config('services.render.plan', 'free'),
                (string) config('services.render.build_command', 'composer install --no-interaction --prefer-dist --optimize-autoloader'),
                (string) config('services.render.start_command', 'php -S 0.0.0.0:$PORT -t public')
            );
        } catch (Throwable $exception) {
            return back()->with('status', 'Failed to create Render service: '.$exception->getMessage());
        }

        $serviceId = (string) ($created['service']['id'] ?? $created['id'] ?? '');
        if ($serviceId === '') {
            return back()->with('status', 'Render service created but service id was not found in response.');
        }

        $environments[$idx]['render_service_id'] = $serviceId;
        $project->update(['environments' => array_values($environments)]);

        return back()->with('status', 'Render service created and linked: '.$serviceId);
    }

    public function editor(Request $request, Project $project): View
    {
        abort_unless($request->user()->canAccessProject($project), 403);

        $allowedBranches = $this->allowedEditorBranches($project);
        $branch = (string) $request->query('branch', '');
        if ($branch === '' || ! in_array($branch, $allowedBranches, true)) {
            $branch = $allowedBranches[0] ?? 'main';
        }
        $request->session()->put($this->editorBranchSessionKey($project), $branch);

        $cloneRoot = $this->resolveEditorCloneRoot($project, $branch);

        return view('projects.editor', [
            'project' => $project,
            'branch' => $branch,
            'local_git_mirror_path' => $cloneRoot,
            'local_git_mirror_configured' => $this->localGitStageService->isConfigured($cloneRoot),
        ]);
    }

    public function editorTree(Request $request, Project $project): JsonResponse
    {
        abort_unless($request->user()->canAccessProject($project), 403);

        if (! $project->repository_full_name) {
            return response()->json(['message' => 'Repository is not set for this project.', 'data' => []], 422);
        }

        $branch = $this->resolveLockedEditorBranch($request, $project);

        try {
            $tree = $this->gitHubService->listTree($request->user(), $project->repository_full_name, $branch);
        } catch (Throwable $exception) {
            return response()->json(['message' => 'Could not load repository tree.', 'data' => []], 422);
        }

        return response()->json(['data' => $tree]);
    }

    public function editorFile(Request $request, Project $project): JsonResponse
    {
        abort_unless($request->user()->canAccessProject($project), 403);

        if (! $project->repository_full_name) {
            return response()->json(['message' => 'Repository is not set for this project.'], 422);
        }

        $validated = $request->validate([
            'path' => ['required', 'string'],
        ]);
        $branch = $this->resolveLockedEditorBranch($request, $project);

        try {
            $file = $this->gitHubService->getFile(
                $request->user(),
                $project->repository_full_name,
                (string) $validated['path'],
                $branch
            );
        } catch (Throwable $exception) {
            return response()->json(['message' => 'Could not load file content.'], 422);
        }

        return response()->json([
            'data' => [
                'path' => (string) $validated['path'],
                'branch' => $branch,
                'content' => (string) ($file['content'] ?? ''),
                'sha' => (string) ($file['sha'] ?? ''),
            ],
        ]);
    }

    public function editorSave(Request $request, Project $project): JsonResponse
    {
        abort_unless($request->user()->canManageProject($project), 403);

        if (! $project->repository_full_name) {
            return response()->json(['message' => 'Repository is not set for this project.'], 422);
        }

        $validated = $request->validate([
            'path' => ['required', 'string'],
            'content' => ['required', 'string'],
            'message' => ['required', 'string', 'max:255'],
        ]);
        $branch = $this->resolveLockedEditorBranch($request, $project);

        try {
            $result = $this->gitHubService->putFile(
                $request->user(),
                $project->repository_full_name,
                (string) $validated['path'],
                (string) $validated['content'],
                (string) $validated['message'],
                $branch
            );
        } catch (Throwable $exception) {
            return response()->json(['message' => 'Save failed: '.$exception->getMessage()], 422);
        }

        return response()->json([
            'message' => 'File committed successfully.',
            'data' => [
                'commit_sha' => (string) ($result['commit']['sha'] ?? ''),
                'html_url' => (string) ($result['commit']['html_url'] ?? ''),
            ],
        ]);
    }

    public function editorCommit(Request $request, Project $project): JsonResponse
    {
        abort_unless($request->user()->canManageProject($project), 403);

        if (! $project->repository_full_name) {
            return response()->json(['message' => 'Repository is not set for this project.'], 422);
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:255'],
            'files' => ['required', 'array', 'min:1'],
            'files.*.path' => ['required', 'string'],
            'files.*.content' => ['required', 'string'],
        ]);
        $branch = $this->resolveLockedEditorBranch($request, $project);

        try {
            $result = $this->gitHubService->commitFiles(
                $request->user(),
                $project->repository_full_name,
                array_values($validated['files']),
                (string) $validated['message'],
                $branch
            );
        } catch (Throwable $exception) {
            return response()->json(['message' => 'Commit failed: '.$exception->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Committed staged files successfully.',
            'data' => $result,
        ]);
    }

    /**
     * Optionally mirrors staged file contents to a local clone and runs git add.
     * Clone path is environment server_path (for locked branch), with env fallback.
     */
    public function editorGitStage(Request $request, Project $project): JsonResponse
    {
        abort_unless($request->user()->canManageProject($project), 403);

        if (! $project->repository_full_name) {
            return response()->json(['message' => 'Repository is not set for this project.'], 422);
        }

        $branch = $this->resolveLockedEditorBranch($request, $project);
        $cloneRoot = $this->resolveEditorCloneRoot($project, $branch);

        if (! $this->localGitStageService->isConfigured($cloneRoot)) {
            return response()->json([
                'message' => 'Local git mirror path not configured/valid. Set environment Server Path for this branch (or GITHUB_EDITOR_CLONE_PATH fallback).',
                'data' => ['local_git' => false],
            ]);
        }

        $validated = $request->validate([
            'files' => ['required', 'array', 'min:1'],
            'files.*.path' => ['required', 'string'],
            'files.*.content' => ['required', 'string'],
        ]);
        try {
            $result = $this->localGitStageService->stageFiles(
                (string) $cloneRoot,
                $project->repository_full_name,
                $branch,
                array_values($validated['files'])
            );
        } catch (Throwable $exception) {
            return response()->json([
                'message' => 'Local git stage failed: '.$exception->getMessage(),
                'data' => ['local_git' => true],
            ], 422);
        }

        return response()->json([
            'message' => 'Staged in local clone.',
            'data' => array_merge(['local_git' => true], $result),
        ]);
    }

    public function editorPush(Request $request, Project $project): JsonResponse
    {
        abort_unless($request->user()->canManageProject($project), 403);

        $branch = $this->resolveLockedEditorBranch($request, $project);

        return response()->json([
            'message' => "Push is automatic for GitHub API commits. Branch {$branch} is up to date.",
            'data' => ['branch' => $branch],
        ]);
    }

    public function branches(Request $request): JsonResponse
    {
        $repo = (string) $request->query('repository');

        if ($repo === '') {
            return response()->json(['data' => []]);
        }

        try {
            $branches = $this->gitHubService->listBranches($request->user(), $repo);
        } catch (Throwable $exception) {
            return response()->json([
                'message' => 'Could not load branches from GitHub.',
                'data' => [],
            ], 422);
        }

        return response()->json(['data' => $branches]);
    }

    private function availableRepositories(Request $request): array
    {
        try {
            if (! $request->user()->github_token) {
                return [];
            }

            return $this->gitHubService->listRepositories($request->user());
        } catch (Throwable) {
            return [];
        }
    }

    private function editorBranchSessionKey(Project $project): string
    {
        return 'editor_locked_branch_project_'.$project->id;
    }

    private function allowedEditorBranches(Project $project): array
    {
        return collect($project->effectiveEnvironments())
            ->pluck('branch')
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function resolveLockedEditorBranch(Request $request, Project $project): string
    {
        $allowed = $this->allowedEditorBranches($project);
        $fallback = $allowed[0] ?? 'main';
        $stored = (string) $request->session()->get($this->editorBranchSessionKey($project), $fallback);
        $locked = in_array($stored, $allowed, true) ? $stored : $fallback;
        $request->session()->put($this->editorBranchSessionKey($project), $locked);

        return $locked;
    }

    private function resolveEditorCloneRoot(Project $project, string $branch): ?string
    {
        $fromEnvironment = collect($project->effectiveEnvironments())
            ->first(function (array $environment) use ($branch): bool {
                return trim((string) ($environment['branch'] ?? '')) === $branch;
            });

        $serverPath = trim((string) ($fromEnvironment['server_path'] ?? ''));
        if ($serverPath !== '') {
            return $serverPath;
        }

        $fallback = trim((string) config('services.github.editor_clone_path'));

        return $fallback !== '' ? $fallback : null;
    }

    private function normalizeEnvironments(array $environments): array
    {
        $items = collect($environments)
            ->map(function (array $env) {
                return [
                    'name' => trim((string) ($env['name'] ?? '')),
                    'branch' => trim((string) ($env['branch'] ?? '')),
                    'deploy_provider' => in_array(($env['deploy_provider'] ?? 'jenkins'), ['jenkins', 'vercel', 'render'], true)
                        ? (string) ($env['deploy_provider'] ?? 'jenkins')
                        : 'jenkins',
                    'vercel_project_id' => trim((string) ($env['vercel_project_id'] ?? '')) ?: null,
                    'vercel_team_id' => trim((string) ($env['vercel_team_id'] ?? '')) ?: null,
                    'render_service_id' => trim((string) ($env['render_service_id'] ?? '')) ?: null,
                    'jenkins_job' => trim((string) ($env['jenkins_job'] ?? '')) ?: null,
                    'server_host' => trim((string) ($env['server_host'] ?? '')) ?: null,
                    'server_path' => trim((string) ($env['server_path'] ?? '')) ?: null,
                    'deploy_command' => trim((string) ($env['deploy_command'] ?? '')) ?: null,
                ];
            })
            ->filter(fn (array $env) => $env['name'] !== '' && $env['branch'] !== '')
            ->values()
            ->all();

        return $items === [] ? [[
            'name' => 'staging',
            'branch' => 'staging',
            'deploy_provider' => 'jenkins',
            'vercel_project_id' => null,
            'vercel_team_id' => null,
            'render_service_id' => null,
            'jenkins_job' => null,
            'server_host' => null,
            'server_path' => null,
            'deploy_command' => null,
        ]] : $items;
    }

    /**
     * @return array{0: array<int, array<string, mixed>>, 1: int}
     */
    private function createMissingRenderServices(Project $project, array $environments): array
    {
        if (! $project->repository_full_name) {
            return [$environments, 0];
        }

        $createdCount = 0;
        $repoUrl = 'https://github.com/'.$project->repository_full_name.'.git';

        foreach ($environments as $idx => $environment) {
            if (($environment['deploy_provider'] ?? 'jenkins') !== 'render') {
                continue;
            }
            if (! empty($environment['render_service_id'])) {
                continue;
            }

            $ownerId = (string) config('services.render.owner_id');
            if ($ownerId === '') {
                continue;
            }

            $environmentName = (string) ($environment['name'] ?? 'env'.$idx);
            $serviceName = Str::of($project->slug.'-'.$environmentName)
                ->lower()
                ->replaceMatches('/[^a-z0-9-]/', '-')
                ->value();

            $created = $this->renderService->createWebService(
                $ownerId,
                $serviceName,
                $repoUrl,
                (string) ($environment['branch'] ?? 'main'),
                (string) config('services.render.runtime', 'php'),
                (string) config('services.render.region', 'oregon'),
                (string) config('services.render.plan', 'free'),
                (string) config('services.render.build_command', 'composer install --no-interaction --prefer-dist --optimize-autoloader'),
                (string) config('services.render.start_command', 'php -S 0.0.0.0:$PORT -t public')
            );

            $serviceId = (string) ($created['service']['id'] ?? $created['id'] ?? '');
            if ($serviceId === '') {
                throw new RuntimeException("Render service created for {$environmentName}, but id not found.");
            }

            $environments[$idx]['render_service_id'] = $serviceId;
            $createdCount++;
        }

        return [$environments, $createdCount];
    }
}
