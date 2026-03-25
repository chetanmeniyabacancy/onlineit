<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - AI Repo Pipeline Manager</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 980px; margin: 32px auto; padding: 0 16px; }
        .grid { display: grid; grid-template-columns: 1fr; gap: 16px; }
        .card { border: 1px solid #ddd; border-radius: 8px; padding: 16px; }
        button { background: #111827; color: #fff; border: 0; padding: 10px 14px; border-radius: 6px; cursor: pointer; }
        input, select { width: 100%; padding: 8px; margin: 8px 0; }
        pre { background: #f4f4f5; padding: 12px; overflow-x: auto; }
        .row { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
        .muted { color: #666; font-size: 14px; }
    </style>
</head>
<body>
    <h1>Dashboard</h1>
    <p class="muted">Signed in as {{ $user->name }} ({{ $user->github_username }})</p>

    @if (session('status'))
        <p>{{ session('status') }}</p>
    @endif

    <div class="grid">
        <div class="card">
            <h2>Create API Token (for Chrome extension)</h2>
            <form action="{{ route('dashboard.token') }}" method="POST">
                @csrf
                <label for="token_name">Token name</label>
                <input id="token_name" name="token_name" placeholder="chrome-extension">
                <button type="submit">Generate Token</button>
            </form>
            @if (session('api_token'))
                <p><strong>Copy this token now:</strong></p>
                <pre>{{ session('api_token') }}</pre>
            @endif
        </div>

        <div class="card">
            <h2>Selected Repository</h2>
            <p><strong>Repo:</strong> {{ $user->selected_repo_full_name ?? 'Not selected' }}</p>
            <p><strong>Branch:</strong> {{ $user->selected_repo_branch ?? 'Not selected' }}</p>

            @if ($repoLoadError)
                <p style="color: #b91c1c;"><strong>{{ $repoLoadError }}</strong></p>
            @else
                <form action="{{ route('dashboard.repository.select') }}" method="POST">
                    @csrf
                    <label for="full_name">Select GitHub repository</label>
                    <select id="full_name" name="full_name" required>
                        <option value="">-- Choose repository --</option>
                        @foreach ($repositories as $repo)
                            <option
                                value="{{ $repo['full_name'] }}"
                                @selected(($user->selected_repo_full_name ?? '') === $repo['full_name'])
                            >
                                {{ $repo['full_name'] }} ({{ $repo['default_branch'] }})
                            </option>
                        @endforeach
                    </select>
                    <button type="submit">Select Repository</button>
                </form>
            @endif

            <p class="muted">
                Use API endpoints from your app/extension:
                <code>GET /api/repos</code>,
                <code>POST /api/repos/select</code>,
                <code>POST /api/pipeline/sync</code>,
                <code>POST /api/claude/prompt</code>.
            </p>
        </div>

        <div class="card">
            <h2>Environment Branch Setup</h2>
            <form action="{{ route('dashboard.branches.save') }}" method="POST">
                @csrf
                <label for="staging_branch">Staging branch</label>
                <select id="staging_branch" name="staging_branch" required>
                    <option value="">-- Select staging branch --</option>
                    @foreach ($branches as $branch)
                        <option
                            value="{{ $branch['name'] }}"
                            @selected(old('staging_branch', $user->staging_branch ?? 'staging') === $branch['name'])
                        >
                            {{ $branch['name'] }}
                        </option>
                    @endforeach
                </select>

                <label for="production_branch">Production branch</label>
                <select id="production_branch" name="production_branch" required>
                    <option value="">-- Select production branch --</option>
                    @foreach ($branches as $branch)
                        <option
                            value="{{ $branch['name'] }}"
                            @selected(old('production_branch', $user->production_branch ?? 'main') === $branch['name'])
                        >
                            {{ $branch['name'] }}
                        </option>
                    @endforeach
                </select>

                <button type="submit">Save Branch Setup</button>
            </form>
            @if ($branchLoadError)
                <p style="color: #b91c1c;"><strong>{{ $branchLoadError }}</strong></p>
            @elseif (empty($branches))
                <p class="muted">Select a repository first to load its branches.</p>
            @endif
            <p class="muted">
                Push to staging branch deploys staging. Push to production branch deploys production.
            </p>
        </div>

        <div class="card">
            <h2>CI/CD Pipeline</h2>
            <form action="{{ route('dashboard.pipeline.sync') }}" method="POST">
                @csrf
                <button type="submit">Sync GitHub Actions Workflow</button>
            </form>
            <p class="muted">
                This creates <code>.github/workflows/ai-website-edit.yml</code> in selected repository.
                Add GitHub Secrets: <code>STAGING_DEPLOY_CMD</code> and <code>PRODUCTION_DEPLOY_CMD</code>
                with your real server deploy commands.
            </p>
        </div>

        <div class="card" id="jenkins">
            <h2>Jenkins Integration</h2>
            @if (! $jenkinsConfigured)
                <p style="color: #b91c1c;"><strong>Set JENKINS_URL in .env to enable Jenkins integration.</strong></p>
            @endif
            @if (session('jenkins_status'))
                <p style="color: #166534;"><strong>{{ session('jenkins_status') }}</strong></p>
            @endif
            @if (session('jenkins_error'))
                <p style="color: #b91c1c;"><strong>{{ session('jenkins_error') }}</strong></p>
            @endif

            @if ($jenkinsConfigured)
                <p class="muted">Jenkins URL: <code>{{ $jenkinsUrl }}</code></p>
            @endif

            <form action="{{ route('dashboard.jenkins.sync') }}" method="POST">
                @csrf
                <button type="submit">Create/Update Jenkins Pipelines</button>
            </form>

            <div class="row" style="margin-top: 10px;">
                <form action="{{ route('dashboard.jenkins.build') }}" method="POST">
                    @csrf
                    <input type="hidden" name="environment" value="staging">
                    <button type="submit">Trigger Staging Build</button>
                </form>
                <form action="{{ route('dashboard.jenkins.build') }}" method="POST">
                    @csrf
                    <input type="hidden" name="environment" value="production">
                    <button type="submit">Trigger Production Build</button>
                </form>
            </div>

            <p class="muted">
                Jenkins jobs are auto-named from repository, with suffixes <code>-staging</code> and
                <code>-production</code>. You can create and trigger them directly here.
            </p>
        </div>

        <div class="card" id="local-sync">
            <h2>Local Deployment Sync</h2>
            @if (session('local_status'))
                <p style="color: #166534;"><strong>{{ session('local_status') }}</strong></p>
            @endif
            @if (session('local_error'))
                <p style="color: #b91c1c;"><strong>{{ session('local_error') }}</strong></p>
            @endif

            <form action="{{ route('dashboard.local.paths') }}" method="POST">
                @csrf
                <label for="local_staging_path">Local staging project path</label>
                <input
                    id="local_staging_path"
                    name="local_staging_path"
                    value="{{ old('local_staging_path', $user->local_staging_path ?? '/opt/lampp/htdocs/MediSphere-staging') }}"
                    placeholder="/opt/lampp/htdocs/MediSphere-staging"
                >

                <label for="local_production_path">Local production project path</label>
                <input
                    id="local_production_path"
                    name="local_production_path"
                    value="{{ old('local_production_path', $user->local_production_path ?? '/opt/lampp/htdocs/MediSphere-prod') }}"
                    placeholder="/opt/lampp/htdocs/MediSphere-prod"
                >

                <button type="submit">Save Local Paths</button>
            </form>

            <div class="row" style="margin-top: 10px;">
                <form action="{{ route('dashboard.local.sync') }}" method="POST">
                    @csrf
                    <input type="hidden" name="environment" value="staging">
                    <button type="submit">Sync Local Staging (git pull)</button>
                </form>
                <form action="{{ route('dashboard.local.sync') }}" method="POST">
                    @csrf
                    <input type="hidden" name="environment" value="production">
                    <button type="submit">Sync Local Production (git pull)</button>
                </form>
            </div>

            <p class="muted">
                This pulls latest code from selected staging/production branch into local folders.
                Your running Next.js ports (3001/3002) will then reflect updated code.
            </p>
        </div>

        <div class="card">
            <h2>Quick cURL Examples</h2>
            <pre>curl -H "Authorization: Bearer YOUR_TOKEN" \
-H "Accept: application/json" \
{{ url('/api/repos') }}

curl -X POST -H "Authorization: Bearer YOUR_TOKEN" \
-H "Content-Type: application/json" -H "Accept: application/json" \
-d '{"full_name":"owner/repo"}' \
{{ url('/api/repos/select') }}

curl -X POST -H "Authorization: Bearer YOUR_TOKEN" \
-H "Accept: application/json" \
{{ url('/api/pipeline/sync') }}</pre>
        </div>

        <div class="row">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit">Logout</button>
            </form>
        </div>
    </div>
</body>
</html>
