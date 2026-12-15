@extends('layouts.app')

@section('content')
<div style="min-height:calc(100vh - 48px); display:flex; align-items:center; justify-content:center; padding:24px;">
    <div style="width:100%; max-width:420px;">
        <div style="margin-bottom:28px;">
            <div style="width:40px; height:40px; display:flex; align-items:center; justify-content:center; border:1px solid #FF6B00; color:#FF6B00; border-radius:6px; font-family:'JetBrains Mono',monospace; font-size:16px; font-weight:700; margin-bottom:20px;">&lt;/&gt;</div>
            <h1 style="font-size:24px; font-weight:600; letter-spacing:-0.02em; margin:0 0 6px 0; color:#F4F4F5;">Create your IJudge account</h1>
            <p style="margin:0; color:#71717A; font-size:14px;">Register to start solving problems.</p>
        </div>

        <div class="panel">
            <div class="panel-body" style="padding:24px;">
                <form method="POST" action="{{ route('register.store') }}" style="display:flex; flex-direction:column; gap:16px;">
                    @csrf
                    <div>
                        <label for="name">Username</label>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="username" placeholder="Your username">
                    </div>
                    <div>
                        <label for="email">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="you@example.com">
                    </div>
                    <div>
                        <label for="password">Password</label>
                        <input id="password" type="password" name="password" required autocomplete="new-password" placeholder="Create a password">
                        <p style="margin:6px 0 0 0; font-size:12px; color:#71717A;">Minimum 6 characters.</p>
                    </div>
                    <button type="submit" class="btn-primary" style="width:100%; justify-content:center; padding:10px 14px; margin-top:4px;">Create account</button>
                </form>
            </div>
        </div>

        <p style="margin-top:20px; font-size:12px; color:#71717A; line-height:1.6;">
            Already have an account?
            <a href="{{ route('login') }}" style="color:#FF8533;">Sign in</a>
        </p>
    </div>
</div>
@endsection
