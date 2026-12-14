@extends('layouts.app')

@section('content')
<div style="max-width:1280px; margin:0 auto; padding:28px 24px;">
    <div style="display:flex; align-items:flex-end; justify-content:space-between; gap:16px; margin-bottom:20px; flex-wrap:wrap;">
        <div>
            <p style="margin:0 0 6px 0; font-size:12px; color:#71717A; font-family:'JetBrains Mono',monospace; letter-spacing:0.04em; text-transform:uppercase;">Administration</p>
            <h1 style="margin:0; font-size:24px; font-weight:600; letter-spacing:-0.02em; color:#F4F4F5;">Users</h1>
            <p style="margin:8px 0 0 0; color:#A1A1AA; font-size:14px;">Manage player and administrator accounts.</p>
        </div>
        <div style="display:flex; align-items:center; gap:8px;">
            <a href="{{ route('admin.problems.index') }}" class="btn-secondary">Problems</a>
            <a href="{{ route('admin.users.index') }}" class="btn-primary">Users</a>
        </div>
    </div>

    <div style="display:grid; grid-template-columns: minmax(0, 1fr) 360px; gap:16px; align-items:start;">
        <div class="panel">
            <div style="overflow-x:auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th style="width:100px;">Role</th>
                            <th style="width:110px; text-align:right;">Submissions</th>
                            <th style="width:100px; text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($users as $user)
                            <tr>
                                <td style="color:#F4F4F5; font-weight:500;">{{ $user->name }}</td>
                                <td style="font-family:'JetBrains Mono',monospace; font-size:12px; color:#A1A1AA;">{{ $user->email }}</td>
                                <td>
                                    @if($user->is_admin)
                                        <span style="font-size:11px; padding:2px 6px; border-radius:4px; background:rgba(255,107,0,0.12); color:#FF8533; border:1px solid rgba(255,107,0,0.35); font-family:'JetBrains Mono',monospace; font-weight:600;">ADMIN</span>
                                    @else
                                        <span style="font-size:11px; padding:2px 6px; border-radius:4px; background:#1A1A1E; color:#A1A1AA; border:1px solid #323238; font-family:'JetBrains Mono',monospace;">PLAYER</span>
                                    @endif
                                </td>
                                <td class="tabular font-mono" style="text-align:right; color:#A1A1AA;">{{ $user->submissions_count }}</td>
                                <td style="text-align:right;">
                                    @if(auth()->id() !== $user->id)
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" style="margin:0;" onsubmit="return confirm('Delete this user and all of their submissions?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-danger" style="padding:5px 9px; font-size:12px;">Delete</button>
                                        </form>
                                    @else
                                        <span style="font-size:11px; color:#71717A; font-family:'JetBrains Mono',monospace;">Current</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                <span style="font-size:13px; font-weight:500; color:#F4F4F5;">Create Account</span>
            </div>
            <div class="panel-body">
                <form method="POST" action="{{ route('admin.users.store') }}" style="display:flex; flex-direction:column; gap:14px;">
                    @csrf
                    <div>
                        <label for="name">Name</label>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" required placeholder="Player Two">
                    </div>
                    <div>
                        <label for="email">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required placeholder="player2@codejudge.local">
                    </div>
                    <div>
                        <label for="password">Password</label>
                        <input id="password" type="password" name="password" required minlength="6" placeholder="Minimum 6 characters">
                    </div>
                    <label style="display:flex; align-items:center; gap:8px; margin:0; cursor:pointer; color:#D4D4D8; font-size:13px;">
                        <input type="checkbox" name="is_admin" value="1" style="width:14px; height:14px; accent-color:#FF6B00;" {{ old('is_admin') ? 'checked' : '' }}>
                        <span>Administrator privileges</span>
                    </label>
                    <button type="submit" class="btn-primary" style="justify-content:center;">Create User</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
