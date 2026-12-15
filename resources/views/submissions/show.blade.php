@extends('layouts.app')

@section('content')
<div style="max-width:1180px; margin:0 auto; padding:28px 24px;">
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
            <div style="display:flex; align-items:center; gap:10px;">
                <span class="verdict" style="color:{{ $submission->statusColor() }}; background:{{ $submission->statusBg() }}; border-color:{{ $submission->statusColor() }}33; font-size:13px; padding:6px 14px;">
                    {{ $submission->status }}
                </span>
                @if(auth()->user()->is_admin)
                    <form method="POST" action="{{ route('admin.submissions.destroy', $submission) }}" style="margin:0;" onsubmit="return confirm('Delete submission #{{ $submission->id }} by {{ addslashes($submission->user->name) }}?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-danger" style="padding:6px 12px; font-size:12px;">Delete</button>
                    </form>
                @endif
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
            <div class="tabular font-mono" style="font-size:14px; color:#F4F4F5;">{{ $submission->runtime_ms !== null ? $submission->runtime_ms . ' ms' : '—' }}</div>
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

    @if(auth()->user()->is_admin)
        <div class="panel" style="margin-bottom:16px; border-color:rgba(255,107,0,0.35);">
            <div class="panel-header" style="height:auto; min-height:44px; padding:10px 16px; gap:12px; flex-wrap:wrap;">
                <div style="display:flex; align-items:center; gap:10px;">
                    <span style="font-size:13px; font-weight:600; color:#F4F4F5;">Submission Debugger</span>
                    <span style="font-size:10px; padding:2px 6px; border-radius:4px; background:rgba(255,107,0,0.12); color:#FF8533; border:1px solid rgba(255,107,0,0.35); font-family:'JetBrains Mono',monospace; font-weight:600;">ADMIN ONLY</span>
                    @if(is_array($debugResults))
                        <span style="font-size:11px; color:#71717A; font-family:'JetBrains Mono',monospace;">
                            Mode: {{ ($debugResults['mode'] ?? 'fail_fast') === 'full_debug' ? 'All Test Cases' : 'Fail-Fast' }}
                            &middot; Executed {{ count($debugResults['cases'] ?? []) }} / {{ $debugResults['total_cases'] ?? 0 }} cases
                        </span>
                    @endif
                </div>
                <div style="display:flex; align-items:center; gap:8px;">
                    <form method="POST" action="{{ route('admin.submissions.rejudge', $submission) }}" style="margin:0;">
                        @csrf
                        <button type="submit" class="btn-secondary" style="padding:5px 10px; font-size:12px;">Rejudge</button>
                    </form>
                    <form method="POST" action="{{ route('admin.submissions.rejudge', $submission) }}" style="margin:0;">
                        @csrf
                        <input type="hidden" name="debug_all" value="1">
                        <button type="submit" class="btn-primary" style="padding:5px 10px; font-size:12px;">Debug All Test Cases</button>
                    </form>
                </div>
            </div>

            <div class="panel-body" style="display:flex; flex-direction:column; gap:14px;">
                @if(!is_array($debugResults))
                    <div style="padding:16px; border:1px dashed #323238; border-radius:6px; color:#A1A1AA; font-size:13px;">
                        No debug trace recorded for this submission yet. Click <span style="color:#FF8533; font-weight:500;">Debug All Test Cases</span> above to run and inspect every hidden test case.
                    </div>
                @else
                    @if(!empty($debugResults['compiler']))
                        @php
                            $compiler = $debugResults['compiler'];
                        @endphp
                        <div style="border:1px solid #222226; border-radius:6px; background:#0E0E10; overflow:hidden;">
                            <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; padding:8px 12px; background:#161619; border-bottom:1px solid #222226; flex-wrap:wrap;">
                                <span style="font-family:'JetBrains Mono',monospace; font-size:12px; color:#A1A1AA;">
                                    Compiler: <span style="color:#F4F4F5;">{{ $compiler['command'] ?? 'gcc' }}</span>
                                </span>
                                <span class="tabular font-mono" style="font-size:11px; padding:2px 7px; border-radius:4px; background:{{ ($compiler['exit_code'] ?? 1) === 0 ? 'rgba(34,197,94,0.12)' : 'rgba(239,68,68,0.12)' }}; color:{{ ($compiler['exit_code'] ?? 1) === 0 ? '#4ADE80' : '#F87171' }}; border:1px solid {{ ($compiler['exit_code'] ?? 1) === 0 ? 'rgba(34,197,94,0.3)' : 'rgba(239,68,68,0.3)' }};">
                                    exit {{ $compiler['exit_code'] ?? '—' }}
                                </span>
                            </div>
                            @if(!empty($compiler['stderr']) || !empty($compiler['stdout']))
                                <pre style="margin:0; padding:12px; font-family:'JetBrains Mono',monospace; font-size:12px; line-height:1.6; color:#E4E4E7; overflow:auto; max-height:180px; white-space:pre-wrap; word-break:break-word;">{{ trim(($compiler['stderr'] ?? '') . "\n" . ($compiler['stdout'] ?? '')) }}</pre>
                            @else
                                <div style="padding:10px 12px; font-size:12px; color:#71717A; font-family:'JetBrains Mono',monospace;">Compiled cleanly with zero warnings.</div>
                            @endif
                        </div>
                    @endif

                    @forelse($debugResults['cases'] ?? [] as $case)
                        @php
                            $caseStatus = $case['status'] ?? 'AC';
                            $caseColor = match ($caseStatus) {
                                'AC' => '#22C55E',
                                'WA' => '#EF4444',
                                'TLE' => '#F59E0B',
                                'RTE' => '#EC4899',
                                default => '#A1A1AA',
                            };
                            $caseBg = match ($caseStatus) {
                                'AC' => 'rgba(34,197,94,0.12)',
                                'WA' => 'rgba(239,68,68,0.12)',
                                'TLE' => 'rgba(245,158,11,0.12)',
                                'RTE' => 'rgba(236,72,153,0.12)',
                                default => 'rgba(161,161,170,0.12)',
                            };
                        @endphp
                        <div style="border:1px solid {{ $caseStatus === 'AC' ? '#222226' : $caseColor . '55' }}; border-radius:6px; background:#0E0E10; overflow:hidden;">
                            <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; padding:9px 12px; background:#161619; border-bottom:1px solid #222226; flex-wrap:wrap;">
                                <div style="display:flex; align-items:center; gap:10px;">
                                    <span style="font-family:'JetBrains Mono',monospace; font-size:12px; font-weight:600; color:#F4F4F5;">Test Case #{{ $case['case_number'] }}</span>
                                    <span class="verdict" style="color:{{ $caseColor }}; background:{{ $caseBg }}; border-color:{{ $caseColor }}44; padding:2px 8px; font-size:11px;">{{ $caseStatus }}</span>
                                    @if(!empty($case['mismatch_line']))
                                        <span style="font-family:'JetBrains Mono',monospace; font-size:11px; color:#F87171;">First difference at line {{ $case['mismatch_line'] }}</span>
                                    @endif
                                </div>
                                <div class="tabular font-mono" style="display:flex; align-items:center; gap:12px; font-size:11px; color:#A1A1AA;">
                                    <span>Runtime: {{ $case['runtime_ms'] ?? 0 }} ms</span>
                                    <span>Exit: {{ $case['exit_code'] ?? 0 }}</span>
                                </div>
                            </div>

                            <div style="display:grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap:12px; padding:12px;">
                                <div>
                                    <div style="font-size:11px; color:#71717A; margin-bottom:6px; text-transform:uppercase; font-family:'JetBrains Mono',monospace;">Input ({{ $submission->problem->inputSourceLabel($case['input_mode'] ?? null) }})</div>
                                    <pre style="margin:0; padding:10px; background:#121214; border:1px solid #222226; border-radius:4px; font-family:'JetBrains Mono',monospace; font-size:12px; line-height:1.5; color:#D4D4D8; overflow:auto; max-height:180px; white-space:pre-wrap; word-break:break-word;">{{ ($case['input'] ?? '') !== '' ? $case['input'] : '(empty)' }}</pre>
                                </div>
                                <div>
                                    <div style="font-size:11px; color:#71717A; margin-bottom:6px; text-transform:uppercase; font-family:'JetBrains Mono',monospace;">Expected Output</div>
                                    <pre style="margin:0; padding:10px; background:#121214; border:1px solid #222226; border-radius:4px; font-family:'JetBrains Mono',monospace; font-size:12px; line-height:1.5; color:#4ADE80; overflow:auto; max-height:180px; white-space:pre-wrap; word-break:break-word;">{{ ($case['expected_output'] ?? '') !== '' ? $case['expected_output'] : '(empty)' }}</pre>
                                </div>
                                <div>
                                    <div style="font-size:11px; color:#71717A; margin-bottom:6px; text-transform:uppercase; font-family:'JetBrains Mono',monospace;">Actual Output (stdout)</div>
                                    <pre style="margin:0; padding:10px; background:#121214; border:1px solid {{ $caseStatus === 'WA' ? 'rgba(239,68,68,0.4)' : '#222226' }}; border-radius:4px; font-family:'JetBrains Mono',monospace; font-size:12px; line-height:1.5; color:{{ $caseStatus === 'AC' ? '#E4E4E7' : '#FCA5A5' }}; overflow:auto; max-height:180px; white-space:pre-wrap; word-break:break-word;">{{ ($case['actual_output'] ?? '') !== '' ? $case['actual_output'] : '(empty)' }}</pre>
                                </div>
                            </div>

                            @if(!empty($case['stderr']))
                                <div style="padding:0 12px 12px 12px;">
                                    <div style="font-size:11px; color:#EC4899; margin-bottom:6px; text-transform:uppercase; font-family:'JetBrains Mono',monospace;">Stderr</div>
                                    <pre style="margin:0; padding:10px; background:#121214; border:1px solid rgba(236,72,153,0.35); border-radius:4px; font-family:'JetBrains Mono',monospace; font-size:12px; line-height:1.5; color:#F9A8D4; overflow:auto; max-height:150px; white-space:pre-wrap; word-break:break-word;">{{ $case['stderr'] }}</pre>
                                </div>
                            @endif
                        </div>
                    @empty
                        @if($submission->status !== 'CE')
                            <div style="font-size:12px; color:#71717A; font-family:'JetBrains Mono',monospace;">No test cases executed.</div>
                        @endif
                    @endforelse
                @endif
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
