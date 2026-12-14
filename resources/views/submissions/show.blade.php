@extends('layouts.app')

@section('content')
<div style="max-width:1100px; margin:0 auto; padding:28px 24px;">
    <div style="margin-bottom:20px;">
        <a href="{{ route('submissions.index') }}" style="font-size:13px; color:#A1A1AA; display:inline-flex; align-items:center; gap:6px; margin-bottom:14px;">
            <span style="color:#71717A;">&larr;</span> Back to submissions
        </a>
        <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:16px; flex-wrap:wrap;">
            <div>
                <p style="margin:0 0 6px 0; font-size:12px; color:#71717A; font-family:'JetBrains Mono',monospace; letter-spacing:0.04em; text-transform:uppercase;">Submission #{{ $submission->id }}</p>
                <h1 style="margin:0; font-size:24px; font-weight:600; letter-spacing:-0.02em; color:#F4F4F5;">
                    <a href="{{ route('problems.show', $submission->problem) }}" style="color:#F4F4F5;">{{ $submission->problem->title }}</a>
                </h1>
            </div>
            <div>
                <span class="verdict" style="color:{{ $submission->statusColor() }}; background:{{ $submission->statusBg() }}; border-color:{{ $submission->statusColor() }}33; font-size:13px; padding:6px 14px;">
                    {{ $submission->status }}
                </span>
            </div>
        </div>
    </div>

    <div style="display:grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap:12px; margin-bottom:16px;">
        <div class="panel" style="padding:14px 16px;">
            <div style="font-size:11px; color:#71717A; margin-bottom:6px; text-transform:uppercase; letter-spacing:0.04em;">User</div>
            <div style="font-size:14px; color:#F4F4F5;">{{ $submission->user->name }}</div>
        </div>
        <div class="panel" style="padding:14px 16px;">
            <div style="font-size:11px; color:#71717A; margin-bottom:6px; text-transform:uppercase; letter-spacing:0.04em;">Language</div>
            <div style="font-size:14px; color:#F4F4F5; font-family:'JetBrains Mono',monospace;">{{ strtoupper($submission->language) }}</div>
        </div>
        <div class="panel" style="padding:14px 16px;">
            <div style="font-size:11px; color:#71717A; margin-bottom:6px; text-transform:uppercase; letter-spacing:0.04em;">Runtime</div>
            <div style="font-size:14px; color:#F4F4F5; font-family:'JetBrains Mono',monospace; font-variant-numeric:tabular-nums;">{{ $submission->runtime_ms !== null ? $submission->runtime_ms . ' ms' : '—' }}</div>
        </div>
        <div class="panel" style="padding:14px 16px;">
            <div style="font-size:11px; color:#71717A; margin-bottom:6px; text-transform:uppercase; letter-spacing:0.04em;">Submitted</div>
            <div style="font-size:14px; color:#F4F4F5;">{{ $submission->created_at->format('M j, Y H:i:s') }}</div>
        </div>
    </div>

    @if($submission->error_message)
        <div class="panel" style="margin-bottom:16px;">
            <div class="panel-header">
                <span style="font-size:13px; font-weight:500; color:#F4F4F5;">Verdict Details</span>
            </div>
            <div style="padding:0;">
                <pre style="margin:0; padding:16px; overflow:auto; font-family:'JetBrains Mono',monospace; font-size:12px; line-height:1.7; color:#E4E4E7; background:#0E0E10; border-radius:0 0 6px 6px; white-space:pre-wrap; word-break:break-word;">{{ $submission->error_message }}</pre>
            </div>
        </div>
    @endif

    <div class="panel">
        <div class="panel-header">
            <span style="font-size:13px; font-weight:500; color:#F4F4F5;">Source Code</span>
            <button type="button" class="btn-ghost" onclick="copyCode()" style="padding:4px 8px; font-size:12px;">Copy</button>
        </div>
        <div style="padding:0;">
            <pre id="source-code" style="margin:0; padding:16px; overflow:auto; font-family:'JetBrains Mono',monospace; font-size:13px; line-height:1.7; color:#E4E4E7; background:#0E0E10; border-radius:0 0 6px 6px; max-height:70vh;"><code>{{ $submission->code }}</code></pre>
        </div>
    </div>
</div>

@push('scripts')
<script>
function copyCode() {
    const code = document.getElementById('source-code').innerText;
    navigator.clipboard.writeText(code);
}
</script>
@endpush
@endsection
