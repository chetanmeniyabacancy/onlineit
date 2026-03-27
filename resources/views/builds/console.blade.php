@extends('layouts.app', ['title' => $title ?? 'Console Output'])

@section('content')
    <div class="row" style="justify-content:space-between; margin-bottom:14px;">
        <div>
            <h2 style="margin:0;">Console Output</h2>
            <div class="muted">
                Project: {{ $project->name }} |
                Build #{{ $build->id }} |
                Env: {{ $build->environment }} |
                Status: {{ $build->status }}
            </div>
        </div>
        <a class="btn secondary" href="{{ route('projects.show', $project) }}">Back to Project</a>
    </div>

    @if (! $build->console_output)
        <div class="card">
            <div class="muted">No console output saved yet. Click “Refresh” on the project page first.</div>
        </div>
    @else
        <div class="card">
            <div class="muted" style="margin-bottom:10px;">Console output:</div>
            <pre style="max-height:75vh; overflow:auto;">{{ $build->console_output }}</pre>
        </div>
    @endif
@endsection

