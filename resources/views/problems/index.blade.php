@extends('layouts.app')

@section('content')
<div style="max-width:1280px; margin:0 auto; padding:28px 24px;">
    <div style="display:flex; align-items:flex-end; justify-content:space-between; gap:16px; margin-bottom:20px; flex-wrap:wrap;">
        <div>
            <p style="margin:0 0 6px 0; font-size:12px; color:#71717A; font-family:'JetBrains Mono',monospace; letter-spacing:0.04em; text-transform:uppercase;">Workspace</p>
            <h1 style="margin:0; font-size:24px; font-weight:600; letter-spacing:-0.02em; color:#F4F4F5;">Problems</h1>
            <p style="margin:8px 0 0 0; color:#A1A1AA; font-size:14px;">Pick a challenge and submit your solution in C, C++, or Python.</p>
        </div>
        <div style="display:flex; align-items:center; gap:12px;">
            <div style="font-size:12px; color:#71717A; font-family:'JetBrains Mono',monospace;">
                {{ $problems->count() }} {{ Str::plural('problem', $problems->count()) }}
            </div>
            <div class="view-toggle" aria-label="Problem list view style">
                <button type="button" class="view-toggle-btn" data-view="list" onclick="setProblemView('list')" title="List view" aria-label="List view">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line>
                        <line x1="3" y1="6" x2="3.01" y2="6"></line><line x1="3" y1="12" x2="3.01" y2="12"></line><line x1="3" y1="18" x2="3.01" y2="18"></line>
                    </svg>
                </button>
                <button type="button" class="view-toggle-btn" data-view="grid" onclick="setProblemView('grid')" title="Grid view" aria-label="Grid view">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect>
                        <rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect>
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div id="problems-list-view" class="panel">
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

    <div id="problems-grid-view" style="display:none;">
        @if($problems->isEmpty())
            <div class="panel">
                <div class="empty-state">
                    <div class="empty-title">No problems yet</div>
                    <div>Problems created by admins will appear here.</div>
                </div>
            </div>
        @else
            <div class="problems-grid">
                @foreach($problems as $index => $problem)
                    @php
                        $solved = in_array($problem->id, $solvedIds ?? []);
                        $attempted = in_array($problem->id, $attemptedIds ?? []);
                        $code = \App\Models\Problem::letterCode($index);
                        $statusLabel = $solved ? 'Solved' : ($attempted ? 'Attempted' : 'Not tried');
                        $statusColor = $solved ? '#22C55E' : ($attempted ? '#F59E0B' : '#71717A');
                        $statusBg = $solved ? 'rgba(34,197,94,0.10)' : ($attempted ? 'rgba(245,158,11,0.10)' : 'rgba(113,113,122,0.10)');
                        $statusBorder = $solved ? 'rgba(34,197,94,0.28)' : ($attempted ? 'rgba(245,158,11,0.28)' : 'rgba(113,113,122,0.2)');
                    @endphp
                    <a href="{{ route('problems.show', $problem) }}" class="problem-card">
                        <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:12px; margin-bottom:14px;">
                            <div style="display:flex; align-items:center; gap:10px; min-width:0;">
                                <span style="display:inline-flex; align-items:center; justify-content:center; min-width:32px; height:32px; padding:0 8px; border-radius:6px; background:#1A1A1E; border:1px solid #2A2A30; font-family:'JetBrains Mono',monospace; font-size:12px; font-weight:700; color:#FF8533; flex:none;">
                                    {{ $code }}
                                </span>
                                <span style="font-size:11px; color:#71717A; font-family:'JetBrains Mono',monospace; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">/{{ $problem->slug }}</span>
                            </div>
                            <span style="display:inline-flex; align-items:center; gap:6px; padding:3px 8px; border-radius:999px; font-size:11px; font-weight:500; color:{{ $statusColor }}; background:{{ $statusBg }}; border:1px solid {{ $statusBorder }}; flex:none;">
                                <span style="width:6px; height:6px; border-radius:999px; background:currentColor;"></span>
                                {{ $statusLabel }}
                            </span>
                        </div>

                        <div style="font-size:15px; font-weight:600; color:#F4F4F5; line-height:1.4; margin-bottom:10px; letter-spacing:-0.01em;">
                            {{ $problem->title }}
                        </div>

                        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:16px;">
                            <span style="color:{{ $problem->difficultyColor() }}; font-size:12px; font-weight:600; font-family:'JetBrains Mono',monospace;">{{ $problem->difficultyLabel() }}</span>
                            @if(auth()->user()->is_admin && !$problem->is_visible)
                                <span style="font-size:10px; padding:2px 6px; border-radius:4px; background:#1A1A1E; color:#A1A1AA; border:1px solid #323238;">HIDDEN</span>
                            @endif
                        </div>

                        <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; margin-top:auto; padding-top:14px; border-top:1px solid #1F1F23; font-family:'JetBrains Mono',monospace; font-size:11px; color:#A1A1AA;">
                            <span>{{ number_format($problem->time_limit / 1000, 1) }}s &middot; {{ $problem->memory_limit }}MB</span>
                            <span>{{ $problem->submissions_count }} {{ Str::plural('sub', $problem->submissions_count) }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>

<style>
    .view-toggle {
        display: inline-flex;
        align-items: center;
        gap: 2px;
        padding: 3px;
        background: #161619;
        border: 1px solid #2A2A30;
        border-radius: 6px;
    }
    .view-toggle-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 28px;
        border: none;
        border-radius: 4px;
        background: transparent;
        color: #71717A;
        cursor: pointer;
        transition: all 120ms cubic-bezier(0.2, 0, 0, 1);
    }
    .view-toggle-btn:hover { color: #F4F4F5; background: #1E1E22; }
    .view-toggle-btn.active {
        color: #FF8533;
        background: rgba(255, 107, 0, 0.12);
        box-shadow: inset 0 0 0 1px rgba(255, 107, 0, 0.28);
    }
    .problems-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 14px;
    }
    .problem-card {
        display: flex;
        flex-direction: column;
        min-height: 168px;
        padding: 16px;
        background: #161619;
        border: 1px solid #2A2A30;
        border-radius: 6px;
        text-decoration: none;
        transition: border-color 150ms cubic-bezier(0.2, 0, 0, 1), transform 150ms cubic-bezier(0.2, 0, 0, 1), background-color 150ms cubic-bezier(0.2, 0, 0, 1);
    }
    .problem-card:hover {
        border-color: #3F3F46;
        background: #18181C;
        transform: translateY(-1px);
    }
    .problem-card:focus-visible {
        outline: 2px solid #FF6B00;
        outline-offset: 2px;
    }
    @media (max-width: 640px) {
        .problems-grid { grid-template-columns: 1fr; }
    }
</style>

<script>
    function setProblemView(view) {
        const next = view === 'grid' ? 'grid' : 'list';
        localStorage.setItem('codejudge_problems_view', next);
        document.getElementById('problems-list-view').style.display = next === 'list' ? 'block' : 'none';
        document.getElementById('problems-grid-view').style.display = next === 'grid' ? 'block' : 'none';
        document.querySelectorAll('.view-toggle-btn[data-view]').forEach((btn) => {
            btn.classList.toggle('active', btn.dataset.view === next);
        });
    }

    setProblemView(localStorage.getItem('codejudge_problems_view') || 'list');
</script>
@endsection
