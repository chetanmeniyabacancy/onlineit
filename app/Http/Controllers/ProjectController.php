<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use App\Services\GitHubService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class ProjectController extends Controller
{
    public function __construct(private readonly GitHubService $gitHubService)
    {
    }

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

        return redirect()->route('projects.show', $project)->with('status', 'Project created.');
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

        return redirect()->route('projects.show', $project)->with('status', 'Project updated.');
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

    private function normalizeEnvironments(array $environments): array
    {
        $items = collect($environments)
            ->map(function (array $env) {
                return [
                    'name' => trim((string) ($env['name'] ?? '')),
                    'branch' => trim((string) ($env['branch'] ?? '')),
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
            'jenkins_job' => null,
            'server_host' => null,
            'server_path' => null,
            'deploy_command' => null,
        ]] : $items;
    }
}
