@extends('layouts.app')

@section('content')
<div style="max-width:1280px; margin:0 auto; padding:28px 24px;">
    <div style="display:flex; align-items:flex-end; justify-content:space-between; gap:16px; margin-bottom:20px;">
        <div>
            <p style="margin:0 0 6px 0; font-size:12px; color:#71717A; font-family:'JetBrains Mono',monospace; letter-spacing:0.04em; text-transform:uppercase;">Workspace</p>
            <h1 style="margin:0; font-size:24px; font-weight:600; letter-spacing:-0.02em; color:#F4F4F5;">Problems</h1>
            <p style="margin:8px 0 0 0; color:#A1A1AA; font-size:14px;">Pick a challenge and submit your solution.</p>
        </div>
        <div style="font-size:12px; color:#71717A; font-family:'JetBrains Mono',monospace;">
            {{ $problems->count() }} {{ Str::plural('problem', $problems->count()) }} &middot; C (GCC C11)
        </div>
    </div>

    <div class="panel">
        <div style="overflow-x:auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width:72px;">Status</th>
                        <th>Title</th>
                        <th style="width:120px;">Difficulty</th>
                        <th style="width:120px;">Limits</th>
                        <th style="width:120px; text-align:right;">Submissions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($problems as $index => $problem)
                        @php
                            $solved = in_array($problem->id, $solvedIds ?? []);
                            $attempted = in_array($problem->id, $attemptedIds ?? []);
                            $code = \App\Models\Problem::letterCode($index);
                        @endphp
                        <tr>
                            <td style="text-align:center;">
                                @if($solved)
                                    <span title="Solved" style="color:#22C55E; font-size:14px; font-weight:700;">&#10003;</span>
                                @elseif($attempted)
                                    <span title="Attempted" style="color:#F59E0B; font-size:12px;">&#9679;</span>
                                @else
                                    <span style="color:#3F3F46;">&mdash;</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('problems.show', $problem) }}" style="color:#F4F4F5; font-weight:500; font-size:14px; display:inline-flex; align-items:center; gap:8px;">
                                    <span style="font-family:'JetBrains Mono',monospace; font-size:12px; color:#FF8533; font-weight:600;">{{ $code }}</span>
                                    <span>{{ $problem->title }}</span>
                                </a>
                                @if(auth()->user()->is_admin && !$problem->is_visible)
                                    <span style="margin-left:8px; font-size:10px; padding:2px 6px; border-radius:4px; background:#1A1A1E; color:#A1A1AA; border:1px solid #323238;">HIDDEN</span>
                                @endif
                                <div style="margin-top:4px; font-size:12px; color:#71717A; font-family:'JetBrains Mono',monospace;">/{{ $problem->slug }}</div>
                            </td>
                            <td>
                                <span style="color:{{ $problem->difficultyColor() }}; font-size:13px; font-weight:500;">{{ $problem->difficultyLabel() }}</span>
                            </td>
                            <td>
                                <span style="font-family:'JetBrains Mono',monospace; font-size:12px; color:#A1A1AA;">
                                    {{ number_format($problem->time_limit / 1000, 1) }}s / {{ $problem->memory_limit }}MB
                                </span>
                            </td>
                            <td style="text-align:right; font-family:'JetBrains Mono',monospace; color:#A1A1AA; font-variant-numeric:tabular-nums;">
                                {{ $problem->submissions_count }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="empty-state">
                                    <div class="empty-title">No problems yet</div>
                                    <div>Problems created by admins will appear here.</div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
