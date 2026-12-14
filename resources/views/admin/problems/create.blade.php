@extends('layouts.app')

@push('head')
<link rel="stylesheet" type="text/css" href="https://unpkg.com/trix@2.1.12/dist/trix.css">
<script type="text/javascript" src="https://unpkg.com/trix@2.1.12/dist/trix.umd.min.js"></script>
<style>
    trix-toolbar .trix-button-group {
        border: 1px solid #323238 !important;
        border-radius: 4px !important;
        overflow: hidden;
        margin-bottom: 8px !important;
    }
    trix-toolbar .trix-button {
        background: #1A1A1E !important;
        border: none !important;
        border-right: 1px solid #323238 !important;
        color: #A1A1AA !important;
    }
    trix-toolbar .trix-button:last-child { border-right: none !important; }
    trix-toolbar .trix-button:hover { background: #242429 !important; color: #F4F4F5 !important; }
    trix-toolbar .trix-button.trix-active { background: #242429 !important; color: #FF6B00 !important; }
    trix-toolbar .trix-button::before { filter: invert(1) opacity(0.7); }
    trix-toolbar .trix-button.trix-active::before { filter: invert(1) opacity(1); }
    trix-toolbar .trix-dialog {
        background: #161619 !important;
        border: 1px solid #323238 !important;
        box-shadow: none !important;
        border-radius: 4px !important;
    }
    trix-toolbar .trix-input--dialog { background: #0E0E10 !important; border: 1px solid #2A2A30 !important; color: #F4F4F5 !important; }
    trix-editor {
        background: #0E0E10 !important;
        border: 1px solid #2A2A30 !important;
        border-radius: 4px !important;
        color: #E4E4E7 !important;
        min-height: 320px;
        padding: 14px !important;
        font-size: 14px;
        line-height: 1.7;
    }
    trix-editor:focus { border-color: #FF6B00 !important; box-shadow: 0 0 0 2px rgba(255,107,0,0.2) !important; }
    trix-editor pre {
        background: #161619 !important;
        border: 1px solid #2A2A30 !important;
        border-radius: 4px !important;
        font-family: 'JetBrains Mono', monospace !important;
        font-size: 13px !important;
    }
    trix-editor a { color: #FF8533 !important; }
    trix-editor blockquote { border-left: 2px solid #FF6B00 !important; color: #A1A1AA !important; }
    .trix-content h1 { font-size: 20px; font-weight: 600; color: #F4F4F5; margin: 0.8em 0 0.4em; }
    .trix-button--icon-attach { display: none !important; } /* disable file attachments for simplicity */
</style>
@endpush

@section('content')
<div style="max-width:1100px; margin:0 auto; padding:28px 24px;">
    <div style="margin-bottom:20px;">
        <a href="{{ route('admin.problems.index') }}" style="font-size:13px; color:#A1A1AA; display:inline-flex; align-items:center; gap:6px; margin-bottom:14px;">
            <span style="color:#71717A;">&larr;</span> Back to problems
        </a>
        <p style="margin:0 0 6px 0; font-size:12px; color:#71717A; font-family:'JetBrains Mono',monospace; letter-spacing:0.04em; text-transform:uppercase;">Administration</p>
        <h1 style="margin:0; font-size:24px; font-weight:600; letter-spacing:-0.02em; color:#F4F4F5;">Create Problem</h1>
        <p style="margin:8px 0 0 0; color:#A1A1AA; font-size:14px;">Define the problem statement, limits, and hidden judge test cases.</p>
    </div>

    @if($errors->any())
        <div class="flash flash-error" style="margin-bottom:16px;">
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

@push('scripts')
<script>
function addTestCase() {
    const container = document.getElementById('test-cases-container');
    const empty = document.getElementById('no-test-cases');
    if (empty) empty.remove();
    const index = container.querySelectorAll('.test-case-row').length;
    const html = `
        <div class="test-case-row" style="border:1px solid #222226; border-radius:6px; background:#0E0E10; overflow:hidden;">
            <div style="display:flex; align-items:center; justify-content:space-between; padding:10px 12px; background:#161619; border-bottom:1px solid #222226;">
                <span style="font-size:12px; color:#A1A1AA; font-family:'JetBrains Mono',monospace;">Case <span class="case-number">${index + 1}</span></span>
                <button type="button" class="btn-ghost" onclick="removeTestCase(this)" style="padding:4px 8px; font-size:12px; color:#F87171;">Remove</button>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; padding:12px;">
                <div>
                    <label>Input (stdin)</label>
                    <textarea name="test_cases[${index}][input]" rows="5" style="font-family:'JetBrains Mono',monospace; font-size:12px; line-height:1.6; resize:vertical;"></textarea>
                </div>
                <div>
                    <label>Expected Output (stdout)</label>
                    <textarea name="test_cases[${index}][expected_output]" rows="5" style="font-family:'JetBrains Mono',monospace; font-size:12px; line-height:1.6; resize:vertical;"></textarea>
                </div>
            </div>
        </div>`;
    container.insertAdjacentHTML('beforeend', html);
    renumberCases();
}
function removeTestCase(btn) {
    btn.closest('.test-case-row').remove();
    renumberCases();
    const container = document.getElementById('test-cases-container');
    if (container.querySelectorAll('.test-case-row').length === 0) {
        container.insertAdjacentHTML('beforeend', '<div id="no-test-cases" style="padding:20px; text-align:center; color:#71717A; font-size:13px; border:1px dashed #2A2A30; border-radius:6px;">No test cases yet. Add at least one to enable automatic judging.</div>');
    }
}
function renumberCases() {
    document.querySelectorAll('#test-cases-container .test-case-row').forEach((row, i) => {
        row.querySelector('.case-number').textContent = i + 1;
        row.querySelectorAll('textarea').forEach(t => {
            t.name = t.name.replace(/test_cases\[\d+\]/, `test_cases[${i}]`);
        });
    });
}
// Prevent Trix from accepting file attachments
document.addEventListener('trix-file-accept', function(e) { e.preventDefault(); });
</script>
@endpush
