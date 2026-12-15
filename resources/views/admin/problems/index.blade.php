@extends('layouts.app')

@section('content')
<div style="max-width:1280px; margin:0 auto; padding:28px 24px;">
    <div style="display:flex; align-items:flex-end; justify-content:space-between; gap:16px; margin-bottom:20px;">
        <div>
            <p style="margin:0 0 6px 0; font-size:12px; color:#71717A; font-family:'JetBrains Mono',monospace; letter-spacing:0.04em; text-transform:uppercase;">Administration</p>
            <h1 style="margin:0; font-size:24px; font-weight:600; letter-spacing:-0.02em; color:#F4F4F5;">Problems</h1>
            <p style="margin:8px 0 0 0; color:#A1A1AA; font-size:14px;">Create and manage coding challenges.</p>
        </div>
        <div style="display:flex; align-items:center; gap:8px;">
            <a href="{{ route('admin.users.index') }}" class="btn-secondary">Users</a>
            <a href="{{ route('admin.problems.template') }}" class="btn-secondary">Download Template</a>
            <a href="{{ route('admin.problems.import') }}" class="btn-secondary">Import YAML</a>
            <a href="{{ route('admin.problems.create') }}" class="btn-primary">New Problem</a>
        </div>
    </div>

    <div class="panel">
        <div style="overflow-x:auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th style="width:110px;">Difficulty</th>
                        <th style="width:100px;">Visible</th>
                        <th style="width:150px;">Input</th>
                        <th style="width:120px;">Limits</th>
                        <th style="width:110px; text-align:right;">Submissions</th>
                        <th style="width:180px; text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($problems as $problem)
                        <tr>
                            <td>
                                <div style="font-weight:500; color:#F4F4F5;">{{ $problem->title }}</div>
                                <div style="margin-top:4px; font-size:12px; color:#71717A; font-family:'JetBrains Mono',monospace;">/{{ $problem->slug }}</div>
                            </td>
                            <td>
                                <span style="color:{{ $problem->difficultyColor() }}; font-size:13px; font-weight:500;">{{ $problem->difficultyLabel() }}</span>
                            </td>
                            <td>
                                @if($problem->is_visible)
                                    <span style="font-size:12px; color:#22C55E;">Visible</span>
                                @else
                                    <span style="font-size:12px; color:#71717A;">Hidden</span>
                                @endif
                            </td>
                            <td style="font-family:'JetBrains Mono',monospace; font-size:12px; color:#A1A1AA;">
                                {{ $problem->inputModeLabel() }}
                            </td>
                            <td style="font-family:'JetBrains Mono',monospace; font-size:12px; color:#A1A1AA;">
                                {{ number_format($problem->time_limit / 1000, 1) }}s / {{ $problem->memory_limit }}MB
                            </td>
                            <td style="text-align:right; font-family:'JetBrains Mono',monospace; color:#A1A1AA; font-variant-numeric:tabular-nums;">
                                {{ $problem->submissions_count }}
                            </td>
                            <td style="text-align:right;">
                                <div style="display:inline-flex; align-items:center; gap:8px;">
                                    <a href="{{ route('problems.show', $problem) }}" class="btn-ghost" style="padding:6px 8px; font-size:12px;">View</a>
                                    <a href="{{ route('admin.problems.edit', $problem) }}" class="btn-secondary" style="padding:6px 10px; font-size:12px;">Edit</a>
                                    <form method="POST" action="{{ route('admin.problems.destroy', $problem) }}" style="margin:0;" onsubmit="return confirm('Delete this problem? This will also delete its submissions and test cases.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger" style="padding:6px 10px; font-size:12px;">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="empty-state">
                                    <div class="empty-title">No problems created</div>
                                    <div>Create your first challenge to get started.</div>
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
