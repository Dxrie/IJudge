@extends('layouts.app')

@section('content')
<div style="min-height:calc(100vh - 48px); display:flex; align-items:center; justify-content:center; padding:24px;">
    <div style="width:100%; max-width:420px;">
        <div style="margin-bottom:28px;">
            <div style="width:40px; height:40px; display:flex; align-items:center; justify-content:center; border:1px solid #FF6B00; color:#FF6B00; border-radius:6px; font-family:'JetBrains Mono',monospace; font-size:16px; font-weight:700; margin-bottom:20px;">&lt;/&gt;</div>
            <h1 style="font-size:24px; font-weight:600; letter-spacing:-0.02em; margin:0 0 6px 0; color:#F4F4F5;">Sign in to IJudge</h1>
            <p style="margin:0; color:#71717A; font-size:14px;">Enter your credentials to access the workspace.</p>
        </div>

        <div class="panel">
            <div class="panel-body" style="padding:24px;">
                <form method="POST" action="{{ route('login.attempt') }}" style="display:flex; flex-direction:column; gap:16px;">
                    @csrf
                    <div>
                        <label for="email">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="you@example.com">
                    </div>
                    <div>
                        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:6px;">
                            <label for="password" style="margin:0;">Password</label>
                        </div>
                        <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="Enter your password">
                    </div>
                    <label style="display:flex; align-items:center; gap:8px; margin:0; cursor:pointer; color:#A1A1AA; font-size:13px;">
                        <input type="checkbox" name="remember" value="1" style="width:14px; height:14px; accent-color:#FF6B00;">
                        <span>Remember me</span>
                    </label>
                    <button type="submit" class="btn-primary" style="width:100%; justify-content:center; padding:10px 14px; margin-top:4px;">Sign in</button>
                </form>
            </div>
        </div>

        <p style="margin-top:20px; font-size:12px; color:#71717A; line-height:1.6;">
            Don't have an account?
            <a href="{{ route('register') }}" style="color:#FF8533;">Create one</a>
        </p>
    </div>
</div>
@endsection
