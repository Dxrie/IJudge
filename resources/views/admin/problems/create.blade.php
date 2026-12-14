@extends('layouts.app')

@section('content')
<div style="max-width:1100px; margin:0 auto; padding:28px 24px;">
    <div style="margin-bottom:20px;">
        <a href="{{ route('admin.problems.index') }}" style="font-size:13px; color:#A1A1AA; display:inline-flex; align-items:center; gap:6px; margin-bottom:14px;">
            <span style="color:#71717A;">&larr;</span> Back to problems
        </a>
        <p style="margin:0 0 6px 0; font-size:12px; color:#71717A; font-family:'JetBrains Mono',monospace; letter-spacing:0.04em; text-transform:uppercase;">Administration</p>
        <h1 style="margin:0; font-size:24px; font-weight:600; letter-spacing:-0.02em; color:#F4F4F5;">Create Problem</h1>
        <p style="margin:8px 0 0 0; color:#A1A1AA; font-size:14px;">Define the problem statement, sample test cases in description, limits, and hidden judge test cases.</p>
    </div>

    @if($errors->any())
        <div class="flash flash-error" style="margin:0 0 16px 0;">
            <div style="font-weight:500; margin-bottom:4px;">Please fix the following:</div>
            <ul style="margin:0; padding-left:18px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @include('admin.problems._form')
</div>
@endsection
