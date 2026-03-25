<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'OnlineIT CI/CD Manager' }}</title>
    <style>
        :root { --bg:#f8fafc; --card:#fff; --text:#0f172a; --muted:#64748b; --border:#e2e8f0; --primary:#0f172a; }
        * { box-sizing: border-box; }
        body { margin:0; font-family: Arial, sans-serif; background:var(--bg); color:var(--text); }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .topbar { display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:20px; }
        .brand { font-weight:700; font-size:20px; }
        .nav { display:flex; gap:8px; flex-wrap:wrap; }
        .btn, button { background:var(--primary); color:#fff; border:none; border-radius:8px; padding:9px 12px; text-decoration:none; cursor:pointer; }
        .btn.secondary { background:#334155; }
        .card { background:var(--card); border:1px solid var(--border); border-radius:12px; padding:16px; }
        .grid { display:grid; grid-template-columns: repeat(3, minmax(0,1fr)); gap:14px; }
        .muted { color:var(--muted); font-size:13px; }
        input, select, textarea { width:100%; padding:10px; border:1px solid var(--border); border-radius:8px; margin-top:5px; margin-bottom:10px; background:#fff; }
        label { font-size:13px; color:#334155; }
        .row { display:flex; gap:12px; flex-wrap:wrap; }
        .status { padding:10px 12px; border-radius:8px; margin-bottom:14px; background:#ecfeff; color:#155e75; border:1px solid #a5f3fc; }
        pre { background:#0b1020; color:#d1e0ff; padding:12px; border-radius:8px; overflow:auto; max-height:300px; }
        table { width:100%; border-collapse:collapse; }
        th, td { text-align:left; border-bottom:1px solid var(--border); padding:8px; font-size:14px; }
        @media (max-width: 960px) { .grid { grid-template-columns:1fr; } }
    </style>
</head>
<body>
<div class="container">
    <div class="topbar">
        <div>
            <div class="brand">OnlineIT CI/CD Manager</div>
            @auth
                <div class="muted">{{ auth()->user()->name }} ({{ auth()->user()->role }})</div>
            @endauth
        </div>
        @auth
            <div class="nav">
                <a class="btn secondary" href="{{ route('projects.index') }}">Projects</a>
                @if (auth()->user()->isAdmin())
                    <a class="btn secondary" href="{{ route('admin.users.index') }}">Users</a>
                @endif
                <form action="{{ route('logout') }}" method="POST">@csrf <button type="submit">Logout</button></form>
            </div>
        @endauth
    </div>

    @if (session('status'))
        <div class="status">{{ session('status') }}</div>
    @endif

    {{ $slot ?? '' }}
    @yield('content')
</div>
</body>
</html>
