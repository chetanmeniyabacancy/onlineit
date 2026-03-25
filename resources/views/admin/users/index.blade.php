@extends('layouts.app', ['title' => 'User Management'])

@section('content')
    <div class="grid" style="grid-template-columns:1fr 2fr;">
        <div class="card">
            <h3>Create User</h3>
            <form method="POST" action="{{ route('admin.users.store') }}">
                @csrf
                <label>Name</label>
                <input name="name" required>
                <label>Email</label>
                <input name="email" type="email" required>
                <label>Role</label>
                <select name="role" required>
                    <option value="user">User</option>
                    <option value="developer">Developer</option>
                    <option value="staff">Staff</option>
                    <option value="admin">Admin</option>
                </select>
                <label>Password</label>
                <input name="password" type="password" required>
                @if ($errors->any()) <div class="muted" style="color:#b91c1c;">{{ $errors->first() }}</div> @endif
                <button type="submit">Create</button>
            </form>
        </div>

        <div class="card">
            <h3>Users</h3>
            <table>
                <thead>
                    <tr><th>Name</th><th>Email</th><th>Role</th><th>Update</th></tr>
                </thead>
                <tbody>
                @foreach ($users as $u)
                    <tr>
                        <td>{{ $u->name }}</td>
                        <td>{{ $u->email }}</td>
                        <td>{{ $u->role }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.users.role', $u) }}">
                                @csrf
                                @method('PATCH')
                                <select name="role" style="margin:0;">
                                    <option value="user" @selected($u->role==='user')>User</option>
                                    <option value="developer" @selected($u->role==='developer')>Developer</option>
                                    <option value="staff" @selected($u->role==='staff')>Staff</option>
                                    <option value="admin" @selected($u->role==='admin')>Admin</option>
                                </select>
                                <button type="submit">Save</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
