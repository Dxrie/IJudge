@extends('layouts.app')

@section('content')
<div style="max-width:1380px; margin:0 auto; padding:28px 24px;">
    <div style="display:flex; align-items:flex-end; justify-content:space-between; gap:16px; margin-bottom:20px; flex-wrap:wrap;">
        <div>
            <p style="margin:0 0 6px 0; font-size:12px; color:#71717A; font-family:'JetBrains Mono',monospace; letter-spacing:0.04em; text-transform:uppercase;">DOMjudge Matrix</p>
            <h1 style="margin:0; font-size:24px; font-weight:600; letter-spacing:-0.02em; color:#F4F4F5;">Scoreboard</h1>
            <p style="margin:8px 0 0 0; color:#A1A1AA; font-size:14px;">Ranked by solved challenges, then total penalty time (20 min per wrong submission).</p>
        </div>
        <div style="display:flex; align-items:center; gap:12px; font-size:12px; color:#A1A1AA; font-family:'JetBrains Mono',monospace;">
            <span style="display:inline-flex; align-items:center; gap:6px;">
                <span style="width:10px; height:10px; border-radius:2px; background:rgba(16,185,129,0.22); border:1px solid #F59E0B;"></span>
                First Blood
            </span>
            <span style="display:inline-flex; align-items:center; gap:6px;">
                <span style="width:10px; height:10px; border-radius:2px; background:rgba(34,197,94,0.16); border:1px solid rgba(34,197,94,0.35);"></span>
                Solved
            </span>
            <span style="display:inline-flex; align-items:center; gap:6px;">
                <span style="width:10px; height:10px; border-radius:2px; background:rgba(239,68,68,0.14); border:1px solid rgba(239,68,68,0.3);"></span>
                Attempted
            </span>
        </div>
    </div>

    <div class="panel" style="overflow:hidden;">
        <div style="overflow-x:auto;">
            <table class="data-table scoreboard-table" style="border-collapse:separate; border-spacing:0;">
                <thead>
                    <tr>
                        <th style="width:60px; position:sticky; left:0; z-index:2; background:#161619; text-align:center;">Rank</th>
                        <th style="min-width:190px; position:sticky; left:60px; z-index:2; background:#161619;">Player</th>
                        <th style="width:76px; text-align:center;">Solved</th>
                        <th style="width:88px; text-align:right; border-right:1px solid #222226;">Penalty</th>
                        @foreach($problems as $index => $problem)
                            @php
                                $code = \App\Models\Problem::letterCode($index);
                            @endphp
                            <th style="min-width:96px; text-align:center;" title="{{ $problem->title }}">
                                <a href="{{ route('problems.show', $problem) }}" style="display:inline-flex; flex-direction:column; align-items:center; gap:2px; color:#F4F4F5;">
                                    <span style="font-family:'JetBrains Mono',monospace; font-size:12px; font-weight:600; color:#FF8533;">{{ $code }}</span>
                                    <span style="font-size:11px; color:#71717A; font-weight:400; max-width:92px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $problem->title }}</span>
                                </a>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $rankIndex => $row)
                        <tr style="height:44px;">
                            <td class="tabular font-mono" style="position:sticky; left:0; z-index:1; background:#121214; text-align:center; color:{{ $rankIndex === 0 && $row['solved'] > 0 ? '#FF8533' : '#A1A1AA' }}; font-weight:600;">
                                {{ $rankIndex + 1 }}
                            </td>
                            <td style="position:sticky; left:60px; z-index:1; background:#121214; color:#F4F4F5; font-weight:500;">
                                {{ $row['user']->name }}
                                @if(auth()->id() === $row['user']->id)
                                    <span style="margin-left:6px; font-size:10px; padding:1px 5px; border-radius:3px; background:rgba(255,107,0,0.12); color:#FF8533; border:1px solid rgba(255,107,0,0.35); font-family:'JetBrains Mono',monospace;">YOU</span>
                                @endif
                            </td>
                            <td class="tabular font-mono" style="text-align:center; color:#F4F4F5; font-weight:600;">
                                {{ $row['solved'] }}
                            </td>
                            <td class="tabular font-mono" style="text-align:right; color:#A1A1AA; border-right:1px solid #222226;">
                                {{ $row['penalty'] }}
                            </td>
                            @foreach($problems as $problem)
                                @php
                                    $cell = $row['cells'][$problem->id];
                                @endphp
                                <td style="padding:4px 6px; text-align:center;">
                                    @if($cell['state'] === 'solved')
                                        <div class="tabular font-mono" style="padding:4px 6px; border-radius:4px; background:{{ $cell['first_blood'] ? 'rgba(16,185,129,0.20)' : 'rgba(34,197,94,0.16)' }}; border:1px solid {{ $cell['first_blood'] ? '#F59E0B' : 'rgba(34,197,94,0.32)' }}; color:#4ADE80; line-height:1.2;">
                                            <div style="font-size:12px; font-weight:600;">{{ $cell['minutes'] }}m</div>
                                            <div style="font-size:10px; color:#A1A1AA;">{{ $cell['tries'] }} {{ Str::plural('try', $cell['tries']) }}</div>
                                        </div>
                                    @elseif($cell['state'] === 'attempted')
                                        <div class="tabular font-mono" style="padding:4px 6px; border-radius:4px; background:rgba(239,68,68,0.14); border:1px solid rgba(239,68,68,0.28); color:#F87171; font-size:12px; font-weight:600;">
                                            -{{ $cell['tries'] }}
                                        </div>
                                    @else
                                        <span style="color:#3F3F46; font-family:'JetBrains Mono',monospace;">&mdash;</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 4 + $problems->count() }}">
                                <div class="empty-state">
                                    <div class="empty-title">No contestants yet</div>
                                    <div>Player rankings will appear here once accounts and submissions exist.</div>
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
