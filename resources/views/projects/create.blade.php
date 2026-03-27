@extends('layouts.app', ['title' => 'Create Project'])

@section('content')
    <div class="card" style="max-width:760px;">
        <h2>Create Project</h2>
        <form method="POST" action="{{ route('projects.store') }}">
            @csrf
            <label>Project Name</label>
            <input name="name" value="{{ old('name') }}" required>

            <label>Repository Full Name (owner/repo)</label>
            <select id="repository_select">
                <option value="">-- Select from GitHub repos --</option>
                @foreach ($repositories as $repo)
                    <option value="{{ $repo['full_name'] }}" @selected(old('repository_full_name') === $repo['full_name'])>
                        {{ $repo['full_name'] }}
                    </option>
                @endforeach
            </select>
            <input id="repository_full_name" name="repository_full_name" value="{{ old('repository_full_name') }}" placeholder="or enter manually: owner/repo">
            <div class="muted" id="branch_status"></div>

            <label>Description</label>
            <textarea name="description" rows="4">{{ old('description') }}</textarea>

            <h3>Environments</h3>
            <div id="env-list">
                @foreach ($environmentRows as $idx => $env)
                    <div class="card env-row" style="margin-bottom:10px;">
                        <div class="row">
                            <div style="flex:1;">
                                <label>Environment Name</label>
                                <input name="environments[{{ $idx }}][name]" value="{{ $env['name'] ?? '' }}" required>
                            </div>
                            <div style="flex:1;">
                                <label>Branch</label>
                                <select class="branch-field" name="environments[{{ $idx }}][branch]" data-current="{{ $env['branch'] ?? '' }}" required>
                                    <option value="{{ $env['branch'] ?? '' }}">{{ $env['branch'] ?? 'Select branch' }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div style="flex:1;">
                                <label>Deploy Provider</label>
                                <select name="environments[{{ $idx }}][deploy_provider]">
                                    <option value="jenkins" @selected(($env['deploy_provider'] ?? 'jenkins') === 'jenkins')>Jenkins</option>
                                    <option value="vercel" @selected(($env['deploy_provider'] ?? '') === 'vercel')>Vercel</option>
                                    <option value="render" @selected(($env['deploy_provider'] ?? '') === 'render')>Render</option>
                                </select>
                            </div>
                            <div style="flex:1;">
                                <label>Vercel Project ID / Name (optional)</label>
                                <input name="environments[{{ $idx }}][vercel_project_id]" value="{{ $env['vercel_project_id'] ?? '' }}" placeholder="my-vercel-project">
                            </div>
                        </div>
                        <label>Vercel Team ID (optional)</label>
                        <input name="environments[{{ $idx }}][vercel_team_id]" value="{{ $env['vercel_team_id'] ?? '' }}" placeholder="If empty, uses VERCEL_TEAM_ID from .env">
                        <div class="muted">Render owner is auto-picked from <code>RENDER_OWNER_ID</code> in .env.</div>
                        <label>Render Service ID (optional)</label>
                        <input name="environments[{{ $idx }}][render_service_id]" value="{{ $env['render_service_id'] ?? '' }}" placeholder="If empty, uses RENDER_SERVICE_ID from .env">
                        <label>Jenkins Job Name (optional)</label>
                        <input name="environments[{{ $idx }}][jenkins_job]" value="{{ $env['jenkins_job'] ?? '' }}">
                        <div class="row">
                            <div style="flex:1;">
                                <label>Server Host (optional)</label>
                                <input name="environments[{{ $idx }}][server_host]" value="{{ $env['server_host'] ?? '' }}">
                            </div>
                            <div style="flex:1;">
                                <label>Server Path (optional)</label>
                                <input name="environments[{{ $idx }}][server_path]" value="{{ $env['server_path'] ?? '' }}">
                            </div>
                        </div>
                        <label>Deploy Command (optional)</label>
                        <textarea
                            name="environments[{{ $idx }}][deploy_command]"
                            rows="3"
                            style="font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, 'Liberation Mono', 'Courier New', monospace; width:100%;"
                            placeholder="ssh user@host 'cd /path && git pull && npm run build'">{{ $env['deploy_command'] ?? '' }}</textarea>
                    </div>
                @endforeach
            </div>
            <button class="btn secondary" type="button" id="add-env">+ Add Environment</button>
            @if ($errors->any()) <div class="muted" style="color:#b91c1c;">{{ $errors->first() }}</div> @endif
            <br><br>
            <button type="submit">Create Project</button>
        </form>
    </div>
    <script>
        (function() {
            const list = document.getElementById('env-list');
            const btn = document.getElementById('add-env');
            let loadedBranches = [];
            btn.addEventListener('click', () => {
                const idx = list.querySelectorAll('.env-row').length;
                const box = document.createElement('div');
                box.className = 'card env-row';
                box.style.marginBottom = '10px';
                box.innerHTML = `
                    <div class="row">
                        <div style="flex:1;">
                            <label>Environment Name</label>
                            <input name="environments[${idx}][name]" required>
                        </div>
                        <div style="flex:1;">
                            <label>Branch</label>
                            <select class="branch-field" name="environments[${idx}][branch]" required>
                                <option value="">Select branch</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div style="flex:1;">
                            <label>Deploy Provider</label>
                            <select name="environments[${idx}][deploy_provider]">
                                <option value="jenkins">Jenkins</option>
                                <option value="vercel">Vercel</option>
                                <option value="render">Render</option>
                            </select>
                        </div>
                        <div style="flex:1;">
                            <label>Vercel Project ID / Name (optional)</label>
                            <input name="environments[${idx}][vercel_project_id]" placeholder="my-vercel-project">
                        </div>
                    </div>
                    <label>Vercel Team ID (optional)</label>
                    <input name="environments[${idx}][vercel_team_id]" placeholder="If empty, uses VERCEL_TEAM_ID from .env">
                    <div class="muted">Render owner is auto-picked from <code>RENDER_OWNER_ID</code> in .env.</div>
                    <label>Render Service ID (optional)</label>
                    <input name="environments[${idx}][render_service_id]" placeholder="If empty, uses RENDER_SERVICE_ID from .env">
                    <label>Jenkins Job Name (optional)</label>
                    <input name="environments[${idx}][jenkins_job]">
                    <div class="row">
                        <div style="flex:1;">
                            <label>Server Host (optional)</label>
                            <input name="environments[${idx}][server_host]">
                        </div>
                        <div style="flex:1;">
                            <label>Server Path (optional)</label>
                            <input name="environments[${idx}][server_path]">
                        </div>
                    </div>
                    <label>Deploy Command (optional)</label>
                    <textarea
                        name="environments[${idx}][deploy_command]"
                        rows="3"
                        style="font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, 'Liberation Mono', 'Courier New', monospace; width:100%;"
                        placeholder="ssh user@host 'cd /path && git pull && npm run build'"></textarea>
                `;
                list.appendChild(box);
                // If repo is already selected, populate this new environment branch immediately.
                if (repoInput.value) {
                    loadBranches(repoInput.value);
                }
            });

            const repoSelect = document.getElementById('repository_select');
            const repoInput = document.getElementById('repository_full_name');
            const status = document.getElementById('branch_status');

            repoSelect.addEventListener('change', () => {
                if (repoSelect.value) {
                    repoInput.value = repoSelect.value;
                    loadBranches(repoSelect.value);
                }
            });

            repoInput.addEventListener('change', () => {
                if (repoInput.value) {
                    loadBranches(repoInput.value);
                }
            });

            async function loadBranches(repo) {
                status.textContent = 'Loading branches...';
                try {
                    const res = await fetch(`{{ route('projects.branches') }}?repository=${encodeURIComponent(repo)}`);
                    const data = await res.json();
                    loadedBranches = data.data || [];
                    applyBranchesToFields(loadedBranches);
                    status.textContent = (data.data || []).length
                        ? `Loaded ${(data.data || []).length} branches from ${repo}.`
                        : 'No branches found for this repository.';
                } catch (e) {
                    status.textContent = 'Failed to load branches.';
                    loadedBranches = [];
                }
            }

            if (repoInput.value) {
                loadBranches(repoInput.value);
            }

            function applyBranchesToFields(branches) {
                document.querySelectorAll('.branch-field').forEach((field) => {
                    const current = field.value || field.getAttribute('data-current') || '';
                    field.innerHTML = '<option value="">Select branch</option>';

                    branches.forEach((b) => {
                        const opt = document.createElement('option');
                        opt.value = b.name;
                        opt.textContent = b.name;
                        if (b.name === current) {
                            opt.selected = true;
                        }
                        field.appendChild(opt);
                    });
                });
            }
        })();
    </script>
@endsection
