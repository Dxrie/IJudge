@extends('layouts.app')

@section('content')
<div style="max-width:1280px; margin:0 auto; padding:28px 24px;">
    <div style="display:flex; align-items:flex-end; justify-content:space-between; gap:16px; margin-bottom:20px;">
        <div>
            <p style="margin:0 0 6px 0; font-size:12px; color:#71717A; font-family:'JetBrains Mono',monospace; letter-spacing:0.04em; text-transform:uppercase;">History</p>
            <h1 style="margin:0; font-size:24px; font-weight:600; letter-spacing:-0.02em; color:#F4F4F5;">Submissions</h1>
            <p style="margin:8px 0 0 0; color:#A1A1AA; font-size:14px;">
                {{ auth()->user()->is_admin ? 'All submissions across the platform.' : 'Your recent submissions.' }}
            </p>
        </div>
    </div>

    <div class="panel">
        <div style="overflow-x:auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width:90px;">ID</th>
                        @if(auth()->user()->is_admin)
                            <th>User</th>
                        @endif
                        <th>Problem</th>
                        <th style="width:120px;">Verdict</th>
                        <th style="width:110px;">Language</th>
                        <th style="width:110px;">Runtime</th>
                        <th style="width:160px;">Submitted</th>
                        @if(auth()->user()->is_admin)
                            <th style="width:150px; text-align:right;">Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($submissions as $submission)
                        <tr>
                            <td style="font-family:'JetBrains Mono',monospace; color:#71717A; font-size:12px;">
                                <a href="{{ route('submissions.show', $submission) }}" style="color:#A1A1AA;">#{{ $submission->id }}</a>
                            </td>
                            @if(auth()->user()->is_admin)
                                <td style="color:#D4D4D8;">{{ $submission->user->name }}</td>
                            @endif
                            <td>
                                <a href="{{ route('problems.show', $submission->problem) }}" style="color:#F4F4F5; font-weight:500;">
                                    {{ $submission->problem->title }}
                                </a>
                            </td>
                            <td>
                                <a href="{{ route('submissions.show', $submission) }}">
                                    <span class="verdict" style="color:{{ $submission->statusColor() }}; background:{{ $submission->statusBg() }}; border-color:{{ $submission->statusColor() }}33;">
                                        {{ $submission->status }}
                                    </span>
                                </a>
                            </td>
                            <td style="font-family:'JetBrains Mono',monospace; font-size:12px; color:#A1A1AA;">{{ strtoupper($submission->language) }}</td>
                            <td style="font-family:'JetBrains Mono',monospace; font-size:12px; color:#A1A1AA; font-variant-numeric:tabular-nums;">
                                {{ $submission->runtime_ms !== null ? $submission->runtime_ms . ' ms' : '—' }}
                            </td>
                            <td style="font-size:12px; color:#71717A;" title="{{ $submission->created_at->toDateTimeString() }}">
                                {{ $submission->created_at->format('M j, Y H:i') }}
                            </td>
                            @if(auth()->user()->is_admin)
                                <td style="text-align:right;">
                                    <div style="display:inline-flex; align-items:center; gap:6px;">
                                        <a href="{{ route('submissions.show', $submission) }}" class="btn-secondary" style="padding:4px 9px; font-size:12px;">Debug</a>
                                        <form method="POST" action="{{ route('admin.submissions.destroy', $submission) }}" style="margin:0;" onsubmit="return confirm('Delete submission #{{ $submission->id }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-danger" style="padding:4px 9px; font-size:12px;">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->is_admin ? 8 : 6 }}">
                                <div class="empty-state">
                                    <div class="empty-title">No submissions yet</div>
                                    <div>Submit a solution from a problem page to see it here.</div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($submissions->hasPages())
            <div style="padding:12px 16px; border-top:1px solid #222226;">
                {{ $submissions->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
