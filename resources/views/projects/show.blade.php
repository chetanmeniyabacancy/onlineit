@extends('layouts.app', ['title' => $project->name])

@section('content')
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
                    <thead><tr><th>Name</th><th>Branch</th><th>Server</th><th>Path</th></tr></thead>
                    <tbody>
                    @foreach ($project->effectiveEnvironments() as $env)
                        <tr>
                            <td>{{ $env['name'] }}</td>
                            <td>{{ $env['branch'] }}</td>
                            <td>{{ $env['server_host'] ?: '-' }}</td>
                            <td>{{ $env['server_path'] ?: '-' }}</td>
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
                    <tr>
                        <td>#{{ $build->id }}</td>
                        <td>{{ $build->environment }}</td>
                        <td>{{ $build->status }}</td>
                        <td>{{ $build->triggerUser?->name ?: '-' }}</td>
                        <td>
                            <form method="POST" action="{{ route('builds.refresh', [$project, $build]) }}">
                                @csrf
                                <button type="submit">Refresh</button>
                            </form>
                            @if ($build->jenkins_url)
                                <a class="btn secondary" style="display:inline-block; margin-top:5px;" href="{{ $build->jenkins_url }}" target="_blank">Open Jenkins</a>
                            @endif
                        </td>
                    </tr>
                    @if ($build->console_output)
                        <tr>
                            <td colspan="5">
                                <div class="muted">Console output:</div>
                                <pre>{{ $build->console_output }}</pre>
                            </td>
                        </tr>
                    @endif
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
@endsection
