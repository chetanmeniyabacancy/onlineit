<!doctype html>
<html lang="en">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Repo Pipeline Manager</title>
            <style>
        body { font-family: Arial, sans-serif; max-width: 860px; margin: 40px auto; padding: 0 16px; }
        .card { border: 1px solid #ddd; border-radius: 8px; padding: 20px; margin-top: 20px; }
        .btn { display: inline-block; background: #24292f; color: #fff; padding: 10px 16px; border-radius: 6px; text-decoration: none; }
            </style>
</head>
<body>
    <h1>AI Repo Pipeline Manager</h1>
    <p>
        Login with GitHub, choose a repository, sync a CI pipeline, and use Claude-powered prompts
        from your Chrome extension to commit website updates.
    </p>

    <div class="card">
        @if (session('error'))
            <p style="color: #b91c1c;"><strong>{{ session('error') }}</strong></p>
        @endif

                    @auth
            <p>You are signed in as <strong>{{ auth()->user()->name }}</strong>.</p>
            <a class="btn" href="{{ route('dashboard') }}">Open Dashboard</a>
                    @else
            <a class="btn" href="{{ route('auth.github.redirect') }}">Continue with GitHub</a>
                    @endauth
        </div>
    </body>
</html>
