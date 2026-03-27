@extends('layouts.app', ['title' => $project->name])

@section('content')
    <style>
        .env-editor-cell { white-space: nowrap; }
        .env-editor-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 110px;
            padding: 8px 10px;
            white-space: nowrap;
        }
    </style>

    <div class="row" style="justify-content:space-between; margin-bottom:14px;">
        <div>
            <h2 style="margin:0;">{{ $project->name }}</h2>
            <div class="muted">Owner: {{ $project->owner->name }} | Repo: {{ $project->repository_full_name ?: 'N/A' }}</div>
        </div>
        @if ($canManage)
            <a class="btn" href="{{ route('projects.edit', $project) }}">Edit Project</a>
        @endif
    </div>

    <div class="grid" style="grid-template-columns:2fr 1fr;">
        <div class="card">
            <h3>Builds</h3>
            <div class="row">
                @foreach ($project->effectiveEnvironments() as $env)
                    <form method="POST" action="{{ route('builds.trigger', $project) }}">
                        @csrf
                        <input type="hidden" name="environment" value="{{ $env['name'] }}">
                        <button type="submit">Trigger {{ ucfirst($env['name']) }} Build</button>
                    </form>
                @endforeach
            </div>

            <div class="card" style="margin-top:12px;">
                <div class="muted">Configured environments and deployment fields</div>
                <table>
                    <thead><tr><th>Name</th><th>Branch</th><th>Provider</th><th>Server</th><th>Path</th><th>Vercel Project</th><th>Render Service</th><th>Editor</th></tr></thead>
                    <tbody>
                    @foreach ($project->effectiveEnvironments() as $env)
                        <tr>
                            <td>{{ $env['name'] }}</td>
                            <td>{{ $env['branch'] }}</td>
                            <td>{{ $env['deploy_provider'] ?? 'jenkins' }}</td>
                            <td>
                                @php
                                    $host = (string) ($env['server_host'] ?? '');
                                    $url = ($host !== '' && (str_starts_with($host, 'http://') || str_starts_with($host, 'https://')))
                                        ? $host
                                        : ($host !== '' ? 'http://'.$host : '');
                                @endphp
                                @if ($url)
                                    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer">{{ $host }}</a>
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $env['server_path'] ?? '-' }}</td>
                            <td>{{ $env['vercel_project_id'] ?? '-' }}</td>
                            <td>{{ $env['render_service_id'] ?? '-' }}</td>
                            <td class="env-editor-cell">
                                @if ($project->repository_full_name)
                                    <a
                                        class="btn secondary env-editor-btn"
                                        href="{{ route('projects.editor', ['project' => $project, 'branch' => ($env['branch'] ?? 'main')]) }}"
                                    >
                                        Open Editor
                                    </a>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <table style="margin-top:12px;">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Env</th>
                        <th>Status</th>
                        <th>Triggered By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($project->builds->sortByDesc('id') as $build)
                    <tr data-build-row data-build-status="{{ $build->status }}">
                        <td>#{{ $build->id }}</td>
                        <td>{{ $build->environment }}</td>
                        <td data-build-status-cell>{{ $build->status }}</td>
                        <td>{{ $build->triggerUser?->name ?: '-' }}</td>
                        <td>
                            <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                                <form method="POST" action="{{ route('builds.refresh', [$project, $build]) }}" data-refresh-form>
                                    @csrf
                                    <button type="submit" class="btn">Refresh</button>
                                </form>

                                @if ($build->console_output)
                                    <a class="btn secondary" href="{{ route('builds.console', [$project, $build]) }}">View Console</a>
                                @endif

                                @if ($build->jenkins_url)
                                    <a class="btn secondary" href="{{ $build->jenkins_url }}" target="_blank">
                                        {{ ($build->provider ?? 'jenkins') === 'vercel' ? 'Open Vercel' : (($build->provider ?? 'jenkins') === 'render' ? 'Open Render' : 'Open Jenkins') }}
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">No builds yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="card">
            <h3>Access Control</h3>
            <div class="muted">Assigned users</div>
            <ul>
                @foreach ($project->users as $member)
                    <li>{{ $member->name }} ({{ $member->role }})</li>
                @endforeach
            </ul>

            @if ($canAssign)
                <form method="POST" action="{{ route('projects.assign', $project) }}">
                    @csrf
                    <label>Grant access user</label>
                    <select name="user_id" required>
                        <option value="">Select user</option>
                        @foreach ($users as $u)
                            @if ($u->id !== auth()->id())
                                <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->role }})</option>
                            @endif
                        @endforeach
                    </select>
                    <button type="submit">Grant Access</button>
                </form>
            @endif
        </div>
    </div>
    <script>
        (function () {
            const pendingRows = Array.from(document.querySelectorAll('[data-build-row]'))
                .filter((row) => ['queued', 'running'].includes((row.getAttribute('data-build-status') || '').toLowerCase()));

            if (!pendingRows.length) return;

            const refreshOnce = async () => {
                for (const row of pendingRows) {
                    const statusCell = row.querySelector('[data-build-status-cell]');
                    if (!statusCell) continue;

                    const current = (statusCell.textContent || '').trim().toLowerCase();
                    if (!['queued', 'running'].includes(current)) continue;

                    const form = row.querySelector('form[data-refresh-form]');
                    if (!form) continue;

                    const action = form.getAttribute('action');
                    const csrf = form.querySelector('input[name="_token"]')?.value;
                    if (!action || !csrf) continue;

                    try {
                        await fetch(action, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': csrf,
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json',
                            },
                            credentials: 'same-origin',
                        });
                    } catch (e) {
                        // Ignore transient polling errors.
                    }
                }

                // Reload once after polling so table statuses and links reflect latest data.
                window.location.reload();
            };

            // Give provider a moment to transition from queued -> running/ready.
            setTimeout(refreshOnce, 8000);
        })();
    </script>
@endsection
