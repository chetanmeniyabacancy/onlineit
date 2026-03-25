@extends('layouts.app', ['title' => 'Projects'])

@section('content')
    <div class="row" style="justify-content:space-between; margin-bottom:12px;">
        <h2 style="margin:0;">Projects</h2>
        @if (! $user->isDeveloper())
            <a class="btn" href="{{ route('projects.create') }}">+ New Project</a>
        @endif
    </div>

    <div class="grid">
        @forelse ($projects as $project)
            <div class="card">
                <h3 style="margin-top:0;">{{ $project->name }}</h3>
                <div class="muted">Owner: {{ $project->owner->name }}</div>
                <div class="muted">Repo: {{ $project->repository_full_name ?: 'N/A' }}</div>
                <div class="muted">Staging: {{ $project->staging_branch }} | Prod: {{ $project->production_branch }}</div>
                <div style="margin-top:12px;">
                    <a class="btn secondary" href="{{ route('projects.show', $project) }}">Open Project</a>
                </div>
            </div>
        @empty
            <div class="card">No projects found for your access.</div>
        @endforelse
    </div>
@endsection
