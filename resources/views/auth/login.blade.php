@extends('layouts.app', ['title' => 'Login'])

@section('content')
    <div class="card" style="max-width:520px; margin:30px auto; box-shadow:0 10px 35px rgba(15,23,42,.08);">
        <h2 style="margin-top:4px;">Welcome Back</h2>
        <p class="muted">Login to manage projects, builds, and team access.</p>
        <form method="POST" action="{{ route('login.attempt') }}">
            @csrf
            <label>Email</label>
            <input type="email" name="email" value="{{ old('email') }}" required>

            <label>Password</label>
            <input type="password" name="password" required>

            <label style="display:flex; gap:8px; align-items:center;">
                <input style="width:auto; margin:0;" type="checkbox" name="remember"> Remember me
            </label>

            @error('email') <div class="muted" style="color:#b91c1c;">{{ $message }}</div> @enderror
            <div class="row" style="margin-top:10px; align-items:center;">
                <button type="submit">Login</button>
                <a class="btn secondary" href="{{ route('register') }}">Create account</a>
                <a class="btn secondary" href="{{ route('auth.github.redirect') }}">Continue with GitHub</a>
            </div>
        </form>
    </div>
@endsection
