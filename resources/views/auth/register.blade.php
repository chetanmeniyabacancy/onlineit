@extends('layouts.app', ['title' => 'Register'])

@section('content')
    <div class="card" style="max-width:560px; margin:30px auto; box-shadow:0 10px 35px rgba(15,23,42,.08);">
        <h2 style="margin-top:4px;">Create Your Account</h2>
        <p class="muted">Sign up as an end user. Admin can later grant extra access.</p>
        <form method="POST" action="{{ route('register.attempt') }}">
            @csrf
            <label>Name</label>
            <input type="text" name="name" value="{{ old('name') }}" required>

            <label>Email</label>
            <input type="email" name="email" value="{{ old('email') }}" required>

            <label>Password</label>
            <input type="password" name="password" required>

            <label>Confirm Password</label>
            <input type="password" name="password_confirmation" required>

            @if ($errors->any())
                <div class="muted" style="color:#b91c1c;">
                    {{ $errors->first() }}
                </div>
            @endif
            <button type="submit">Create Account</button>
        </form>
        <div class="row" style="margin-top:10px;">
            <a class="btn secondary" href="{{ route('login') }}">Back to login</a>
            <a class="btn secondary" href="{{ route('auth.github.redirect') }}">Sign up with GitHub</a>
        </div>
    </div>
@endsection
