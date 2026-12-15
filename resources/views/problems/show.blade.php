@extends('layouts.app', ['bodyClass' => 'workspace-body', 'mainClass' => 'workspace-main'])

@push('head')
<style>
    .workspace-body { height: 100vh; overflow: hidden; }
    .workspace-main { height: calc(100vh - 48px); overflow: hidden; padding: 0; }
    .workspace {
        height: 100%;
        display: grid;
        grid-template-columns: minmax(320px, 45fr) 5px minmax(360px, 55fr);
        background: #0A0A0B;
    }
    .pane { min-width: 0; min-height: 0; overflow: hidden; display: flex; flex-direction: column; }
    .pane-scroll { overflow: auto; min-height: 0; flex: 1; }
    .gutter {
        background: #1A1A1E; cursor: col-resize; position: relative;
        transition: background 120ms cubic-bezier(0.2,0,0,1);
    }
    .gutter:hover, .gutter.dragging { background: #FF6B00; }
    .tab-bar {
        height: 40px; display: flex; align-items: flex-end; gap: 2px; padding: 0 12px;
        background: #161619; border-bottom: 1px solid #222226; flex: none;
    }
    .tab-btn {
        padding: 9px 12px; font-size: 13px; color: #A1A1AA; background: transparent; border: none;
        border-bottom: 2px solid transparent; cursor: pointer; font-family: inherit;
        transition: color 120ms cubic-bezier(0.2,0,0,1);
    }
    .tab-btn:hover { color: #F4F4F5; }
    .tab-btn.active { color: #F4F4F5; border-bottom-color: #FF6B00; }
    .problem-meta-pill {
        display: inline-flex; align-items: center; gap: 6px; padding: 3px 8px; border-radius: 4px;
        font-size: 11px; font-family: 'JetBrains Mono', monospace; color: #A1A1AA;
        background: #1A1A1E; border: 1px solid #2A2A30;
    }
    .prose { color: #D4D4D8; font-size: 15px; line-height: 1.65; max-width: 68ch; }
    .prose p { margin: 0 0 1em 0; }
    .prose p:last-child { margin-bottom: 0; }
    .prose h1, .prose h2, .prose h3 { color: #F4F4F5; font-weight: 600; letter-spacing: -0.02em; margin: 1.35em 0 0.55em 0; line-height: 1.3; }
    .prose h1 { font-size: 20px; }
    .prose h2 { font-size: 17px; }
    .prose h3 { font-size: 15px; }
    .prose ul, .prose ol { margin: 0.6em 0 1em 1.25em; padding: 0; }
    .prose li { margin: 0.35em 0; }
    .prose pre {
        background: #0E0E10; border: 1px solid #2A2A30; border-radius: 4px; padding: 12px 14px;
        overflow: auto; font-family: 'JetBrains Mono', monospace; font-size: 13px; line-height: 1.6; color: #E4E4E7;
        margin: 0.9em 0; position: relative;
    }
    .prose code {
        font-family: 'JetBrains Mono', monospace; font-size: 0.85em; color: #F4F4F5;
        background: #1A1A1E; border: 1px solid #2A2A30; padding: 1px 5px; border-radius: 3px;
    }
    .prose pre code { background: transparent; border: none; padding: 0; font-size: inherit; color: inherit; }
    .prose strong { color: #F4F4F5; }
    .prose blockquote { margin: 1em 0; padding-left: 14px; border-left: 2px solid #FF6B00; color: #A1A1AA; }
    .prose table { width: 100%; border-collapse: collapse; margin: 1em 0; font-size: 14px; }
    .prose th, .prose td { border: 1px solid #2A2A30; padding: 8px 10px; text-align: left; }
    .prose th { background: #161619; color: #A1A1AA; font-weight: 500; }
    .editor-header {
        height: 42px; display: flex; align-items: center; justify-content: space-between; gap: 10px;
        padding: 0 12px; background: #161619; border-bottom: 1px solid #222226; flex: none;
    }
    .mode-switch {
        display: inline-flex; align-items: center; background: #0E0E10; border: 1px solid #2A2A30;
        border-radius: 4px; padding: 2px;
    }
    .mode-btn {
        background: transparent; border: none; color: #A1A1AA; font-size: 12px; font-weight: 500;
        padding: 4px 10px; border-radius: 3px; cursor: pointer; font-family: inherit;
        transition: all 120ms cubic-bezier(0.2,0,0,1);
    }
    .mode-btn:hover { color: #F4F4F5; }
    .mode-btn.active { background: #242429; color: #F4F4F5; border: 1px solid #323238; }
    .lang-badge {
        display: inline-flex; align-items: center; gap: 6px; padding: 4px 9px; border-radius: 4px;
        background: rgba(255, 107, 0, 0.12); border: 1px solid rgba(255, 107, 0, 0.35);
        color: #FF8533; font-family: 'JetBrains Mono', monospace; font-size: 12px; font-weight: 600;
    }
    .editor-wrap { flex: 1; min-height: 0; position: relative; background: #121214; }
    #monaco-editor { position: absolute; inset: 0; }
    .upload-panel {
        flex: 1; min-height: 0; overflow: auto; padding: 20px; background: #121214;
        display: none; flex-direction: column; gap: 14px;
    }
    .upload-dropzone {
        border: 1px dashed #323238; border-radius: 6px; background: #0E0E10;
        padding: 28px 20px; text-align: center; cursor: pointer;
        transition: border-color 120ms cubic-bezier(0.2,0,0,1), background 120ms cubic-bezier(0.2,0,0,1);
    }
    .upload-dropzone:hover, .upload-dropzone.dragover {
        border-color: #FF6B00; background: rgba(255, 107, 0, 0.06);
    }
    .console-resizer { height: 5px; background: #1A1A1E; cursor: row-resize; flex: none; }
    .console-resizer:hover, .console-resizer.dragging { background: #FF6B00; }
    .console-body { padding: 12px; overflow: auto; flex: 1; min-height: 0; }
    .action-footer {
        height: 48px; border-top: 1px solid #222226; background: #161619;
        display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 0 12px; flex: none;
    }
    .select-sm {
        background: #0E0E10; border: 1px solid #2A2A30; color: #F4F4F5; border-radius: 4px;
        padding: 4px 8px; font-size: 12px; font-family: 'JetBrains Mono', monospace; outline: none; width: auto;
    }
    #font-size-range { -webkit-appearance: auto; appearance: auto; background: transparent; border: none; padding: 0; width: 110px; }
    #font-size-range:focus { box-shadow: none; border-color: transparent; outline: none; }
    .right-split { display: flex; flex-direction: column; min-height: 0; height: 100%; }
    .editor-area { display: flex; flex-direction: column; min-height: 160px; flex: 1 1 62%; }
    .console-area { display: flex; flex-direction: column; min-height: 48px; flex: 0 0 230px; }
    .console-area.collapsed { flex: 0 0 48px !important; }
    .console-area.collapsed .console-content-wrap { display: none; }
    .copy-pre-btn {
        position: absolute; top: 8px; right: 8px; padding: 3px 8px; font-size: 11px;
        font-family: 'JetBrains Mono', monospace; background: #1A1A1E; color: #A1A1AA;
        border: 1px solid #323238; border-radius: 4px; cursor: pointer;
    }
    .copy-pre-btn:hover { color: #F4F4F5; border-color: #52525B; }
    @media (max-width: 1000px) {
        .workspace-body { height: auto; overflow: auto; }
        .workspace-main { height: auto; overflow: visible; }
        .workspace { grid-template-columns: 1fr; height: auto; }
        .gutter { display: none; }
        .pane { min-height: 50vh; }
        .editor-wrap { min-height: 400px; position: relative; }
        #monaco-editor { position: absolute; }
    }
</style>
@endpush

@section('content')
<div class="workspace" id="workspace">
    {{-- Left Pane: Problem Description & Submissions --}}
    <div class="pane" style="background:#121214; border-right:1px solid #222226;">
        <div class="tab-bar">
            <button class="tab-btn active" data-left-tab="description" onclick="switchLeftTab('description')">Description</button>
            <button class="tab-btn" data-left-tab="submissions" onclick="switchLeftTab('submissions')">Submissions</button>
        </div>

        <div id="left-tab-description" class="pane-scroll" style="padding:24px 24px 32px 24px;">
            <div style="margin-bottom:20px; padding-bottom:20px; border-bottom:1px solid #222226;">
                <div style="display:flex; align-items:center; gap:10px; margin-bottom:10px;">
                    <span class="problem-meta-pill" style="color:#FF8533; border-color:rgba(255,107,0,0.35); background:rgba(255,107,0,0.12);">{{ $problemCode }}</span>
                    <span style="color:{{ $problem->difficultyColor() }}; font-size:13px; font-weight:600;">{{ $problem->difficultyLabel() }}</span>
                    <span class="problem-meta-pill">C11 Only</span>
                    <span class="problem-meta-pill" title="How this problem receives test case input">Input: {{ $problem->inputModeLabel() }}</span>
                </div>
                <h1 style="margin:0 0 14px 0; font-size:20px; font-weight:600; letter-spacing:-0.02em; color:#F4F4F5; line-height:1.3;">{{ $problem->title }}</h1>
                <div style="display:flex; flex-wrap:wrap; gap:8px;">
                    <span class="problem-meta-pill"><span style="color:#71717A;">Time</span> {{ number_format($problem->time_limit / 1000, 1) }}s</span>
                    <span class="problem-meta-pill"><span style="color:#71717A;">Memory</span> {{ $problem->memory_limit }} MB</span>
                </div>
            </div>

            <div class="prose" id="problem-prose">
                {!! $problem->description !!}
            </div>
        </div>

        <div id="left-tab-submissions" class="pane-scroll" style="display:none; padding:0;">
            <div id="live-verdict-banner" style="display:none; margin:12px; padding:12px 14px; border-radius:6px; border:1px solid #222226; background:#161619;"></div>

            <table class="data-table" id="submissions-table" style="{{ $submissions->isEmpty() ? 'display:none;' : '' }}">
                <thead>
                    <tr>
                        <th>Status</th>
                        <th>Language</th>
                        <th>Runtime</th>
                        <th>When</th>
                    </tr>
                </thead>
                <tbody id="submissions-tbody">
                    @foreach($submissions as $sub)
                        <tr>
                            <td>
                                <a href="{{ route('submissions.show', $sub) }}">
                                    <span class="verdict" style="color:{{ $sub->statusColor() }}; background:{{ $sub->statusBg() }}; border-color:{{ $sub->statusColor() }}33;">
                                        {{ $sub->status }}
                                    </span>
                                </a>
                            </td>
                            <td style="font-family:'JetBrains Mono',monospace; font-size:12px; color:#A1A1AA;">{{ strtoupper($sub->language) }}</td>
                            <td class="tabular font-mono" style="font-size:12px; color:#A1A1AA;">
                                {{ $sub->runtime_ms !== null ? $sub->runtime_ms . ' ms' : '—' }}
                            </td>
                            <td style="font-size:12px; color:#71717A;">{{ $sub->created_at->diffForHumans() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div id="submissions-empty" class="empty-state" style="padding-top:64px; {{ $submissions->isEmpty() ? '' : 'display:none;' }}">
                <div class="empty-title">No submissions yet</div>
                <div>Your submissions for this problem will appear here.</div>
            </div>
        </div>
    </div>

    <div class="gutter" id="gutter"></div>

    {{-- Right Pane: C Editor / File Upload + Console --}}
    <div class="pane" style="background:#121214; min-width:0;">
        <form id="submit-form" method="POST" action="{{ route('problems.submit', $problem) }}" enctype="multipart/form-data" class="right-split">
            @csrf
            <input type="hidden" name="language" id="language-input" value="{{ old('language', 'c') }}">
            <input type="hidden" name="submission_mode" id="submission-mode-input" value="{{ old('submission_mode', 'editor') }}">

            <div class="editor-area" id="editor-area">
                <div class="editor-header">
                    <div style="display:flex; align-items:center; gap:10px;">
                        <select id="language-select" class="select-sm" title="Programming language" style="min-width:150px;">
                            <option value="c">C (GCC C11)</option>
                            <option value="cpp">C++17 (G++)</option>
                            <option value="python">Python 3</option>
                        </select>
                        <div class="mode-switch" role="tablist" aria-label="Code input mode">
                            <button type="button" class="mode-btn active" data-mode="editor" onclick="setSubmissionMode('editor')">Code Editor</button>
                            <button type="button" class="mode-btn" data-mode="upload" id="upload-mode-btn" onclick="setSubmissionMode('upload')">Upload File</button>
                        </div>
                    </div>
                    <div style="display:flex; align-items:center; gap:8px;">
                        <div id="font-size-control" style="display:inline-flex; align-items:center; gap:8px; padding:4px 8px; border:1px solid #2A2A30; border-radius:4px; background:#0E0E10;">
                            <span style="font-size:11px; color:#71717A; font-family:'JetBrains Mono',monospace;">Size</span>
                            <input id="font-size-range" type="range" min="10" max="28" step="1" value="13" oninput="changeEditorFontSize(this.value)" title="Editor font size" style="width:110px; accent-color:#FF6B00; cursor:pointer; margin:0;">
                            <span id="font-size-value" class="tabular font-mono" style="font-size:11px; color:#A1A1AA; min-width:36px; text-align:right;">13px</span>
                        </div>
                        <button type="button" id="reset-code-btn" class="btn-ghost" onclick="resetCode()" title="Reset to starter template" style="padding:6px 8px; font-size:12px;">Reset</button>
                    </div>
                </div>

                {{-- Option 1: Code Directly in Monaco Editor --}}
                <div class="editor-wrap" id="editor-wrap">
                    <div id="monaco-editor"></div>
                    <textarea id="fallback-editor" style="display:none; position:absolute; inset:0; width:100%; height:100%; border:none; border-radius:0; resize:none; padding:14px; font-family:'JetBrains Mono',monospace; font-size:13px; line-height:1.6; background:#121214; color:#F4F4F5;"></textarea>
                </div>

                {{-- Option 2: Upload source file directly --}}
                <div class="upload-panel" id="upload-panel">
                    <label for="code-file" class="upload-dropzone" id="upload-dropzone" style="margin:0;">
                        <div id="upload-dropzone-title" style="font-family:'JetBrains Mono',monospace; font-size:13px; color:#FF8533; font-weight:600; margin-bottom:6px;">Drop your source file here</div>
                        <div id="upload-dropzone-subtitle" style="font-size:12px; color:#A1A1AA;">or click to browse from your computer (.c, .cpp, .py, .txt &mdash; max 2 MB)</div>
                        <input type="file" name="code_file" id="code-file" accept=".c,.h,.cpp,.cc,.cxx,.hpp,.py,.txt" style="display:none;">
                    </label>

                    <div id="upload-preview-card" class="panel" style="display:none; flex:1; min-height:0; flex-direction:column;">
                        <div class="panel-header">
                            <div style="display:flex; align-items:center; gap:10px;">
                                <span id="file-name" style="font-family:'JetBrains Mono',monospace; font-size:12px; color:#F4F4F5; font-weight:600;"></span>
                                <span id="file-meta" style="font-family:'JetBrains Mono',monospace; font-size:11px; color:#71717A;"></span>
                            </div>
                            <div style="display:flex; align-items:center; gap:8px;">
                                <button type="button" class="btn-ghost" onclick="loadUploadedIntoEditor()" style="padding:4px 8px; font-size:12px;">Open in Editor</button>
                                <button type="button" class="btn-ghost" onclick="clearUploadedFile()" style="padding:4px 8px; font-size:12px; color:#F87171;">Clear</button>
                            </div>
                        </div>
                        <pre id="upload-preview-code" style="margin:0; padding:14px; overflow:auto; flex:1; font-family:'JetBrains Mono',monospace; font-size:12px; line-height:1.6; color:#E4E4E7; background:#0E0E10; border-radius:0 0 6px 6px;"></pre>
                    </div>
                </div>

                <textarea name="code" id="code-input" style="display:none;">{{ old('code') }}</textarea>
            </div>

            <div class="console-area" id="console-area">
                <div class="console-content-wrap" style="display:flex; flex-direction:column; flex:1; min-height:0;">
                    <div class="console-resizer" id="console-resizer" title="Drag to resize console"></div>
                    <div class="tab-bar" style="height:38px;">
                        <button type="button" class="tab-btn active" data-bottom-tab="testcase" onclick="switchBottomTab('testcase')">Testcase</button>
                        <button type="button" class="tab-btn" data-bottom-tab="result" onclick="switchBottomTab('result')">Test Result</button>
                        <div style="margin-left:auto; display:flex; align-items:center; padding-bottom:6px; font-size:11px; color:#71717A; font-family:'JetBrains Mono',monospace;">
                            Hidden judge test cases are never displayed
                        </div>
                    </div>

                    <div id="bottom-tab-testcase" class="console-body">
                        <label for="custom-input" style="margin-bottom:6px;">Custom Input ({{ $problem->inputSourceLabel() }}) &mdash; copy sample input from the problem description to test locally</label>
                        <textarea id="custom-input" rows="4" style="min-height:84px; resize:vertical; font-family:'JetBrains Mono',monospace; font-size:12px; line-height:1.6;" placeholder="Paste sample input from the problem description here and click Run..."></textarea>
                        @if($problem->usesFileInput())
                            <div style="margin-top:7px; font-size:11px; color:#71717A; font-family:'JetBrains Mono',monospace;">
                                File mode: input is written to <span style="color:#FF8533;">{{ App\Models\Problem::INPUT_FILE_NAME }}</span> in the program directory; stdin stays empty.
                            </div>
                        @endif
                    </div>

                    <div id="bottom-tab-result" class="console-body" style="display:none;">
                        <div id="test-result-empty" style="color:#71717A; font-size:13px; padding:12px 0;">
                            Click <span style="color:#E4E4E7; font-weight:500;">Run</span> to test against your custom input, or <span style="color:#FF8533; font-weight:500;">Submit</span> to judge against hidden test cases.
                        </div>
                        <div id="test-result-box" style="display:none; flex-direction:column; gap:10px;">
                            <div style="display:flex; align-items:center; justify-content:space-between; gap:12px;">
                                <div style="display:flex; align-items:center; gap:10px;">
                                    <span id="result-status-pill" class="verdict"></span>
                                    <span id="result-runtime" class="tabular font-mono" style="font-size:12px; color:#A1A1AA;"></span>
                                </div>
                                <a id="result-submission-link" href="#" style="display:none; font-size:12px; color:#FF8533; font-family:'JetBrains Mono',monospace;">View details &rarr;</a>
                            </div>
                            <div id="result-output-wrap" style="display:none;">
                                <div style="font-size:11px; color:#71717A; margin-bottom:4px; text-transform:uppercase;">stdout</div>
                                <pre id="result-stdout" style="margin:0; padding:10px 12px; background:#0E0E10; border:1px solid #2A2A30; border-radius:4px; font-family:'JetBrains Mono',monospace; font-size:12px; line-height:1.5; color:#E4E4E7; overflow:auto; max-height:120px;"></pre>
                            </div>
                            <div id="result-error-wrap" style="display:none;">
                                <div style="font-size:11px; color:#71717A; margin-bottom:4px; text-transform:uppercase;">Compiler / Verdict Output</div>
                                <pre id="result-error" style="margin:0; padding:10px 12px; background:#0E0E10; border:1px solid rgba(239,68,68,0.3); border-radius:4px; font-family:'JetBrains Mono',monospace; font-size:12px; line-height:1.5; color:#FCA5A5; overflow:auto; max-height:140px; white-space:pre-wrap; word-break:break-word;"></pre>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="action-footer">
                    <div style="display:flex; align-items:center; gap:12px;">
                        <button type="button" class="btn-ghost" id="console-toggle-btn" onclick="toggleConsole()" style="padding:5px 8px; font-size:12px;">
                            Console <span id="console-caret">&#9662;</span>
                        </button>
                        <span style="font-size:11px; color:#71717A; font-family:'JetBrains Mono',monospace;">
                            Ctrl+' Run &middot; Ctrl+Enter Submit
                        </span>
                    </div>
                    <div style="display:flex; align-items:center; gap:8px;">
                        <button type="button" class="btn-secondary" id="run-btn" onclick="runCustomCode()">Run</button>
                        <button type="submit" class="btn-primary" id="submit-btn">Submit</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/monaco-editor/0.52.2/min/vs/loader.min.js"></script>
<script>
    const languageConfig = {
        c: {
            label: 'C (GCC C11)',
            monaco: 'c',
            accept: '.c,.h,.txt',
            uploadLabel: 'Drop your .c source file here',
            uploadHint: 'or click to browse from your computer (.c, .h, .txt — max 2 MB)',
            template: `#include <stdio.h>\n#include <stdlib.h>\n\nint main(void) {\n    /* Write your C solution here */\n\n    return 0;\n}\n`
        },
        cpp: {
            label: 'C++17 (G++)',
            monaco: 'cpp',
            accept: '.cpp,.cc,.cxx,.hpp,.h,.txt',
            uploadLabel: 'Drop your C++ source file here',
            uploadHint: 'or click to browse from your computer (.cpp, .cc, .cxx, .h, .txt — max 2 MB)',
            template: `#include <bits/stdc++.h>\nusing namespace std;\n\nint main() {\n    ios::sync_with_stdio(false);\n    cin.tie(NULL);\n\n    // Write your C++ solution here\n\n    return 0;\n}\n`
        },
        python: {
            label: 'Python 3',
            monaco: 'python',
            accept: '.py,.txt',
            uploadLabel: 'Drop your Python source file here',
            uploadHint: 'or click to browse from your computer (.py, .txt — max 2 MB)',
            template: `import sys\n\ndef solve():\n    # Write your Python solution here\n    data = sys.stdin.read().strip()\n    if not data:\n        return\n    # print(data)\n\nif __name__ == "__main__":\n    solve()\n`
        }
    };

    const problemId = {{ $problem->id }};
    const initialOldCode = @json(old('code'));
    const initialOldLanguage = @json(old('language', 'c'));
    const runUrl = @json(route('problems.run', $problem));
    const submitUrl = @json(route('problems.submit', $problem));
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    let editor = null;
    let currentMode = @json(old('submission_mode', 'editor'));
    let currentLanguage = languageConfig[initialOldLanguage] ? initialOldLanguage : (localStorage.getItem(`codejudge_problem_${problemId}_lang`) || 'c');
    if (!languageConfig[currentLanguage]) currentLanguage = 'c';
    let uploadedFileText = '';
    const fallbackEditor = document.getElementById('fallback-editor');
    const languageSelect = document.getElementById('language-select');
    const languageInput = document.getElementById('language-input');
    const fontSizeStorageKey = 'codejudge_editor_font_size';
    const savedFontSize = parseInt(localStorage.getItem(fontSizeStorageKey) || '13', 10);
    const initialFontSize = Number.isFinite(savedFontSize) ? Math.min(28, Math.max(10, savedFontSize)) : 13;

    function storageKeyFor(lang) {
        return `codejudge_problem_${problemId}_code_${lang}`;
    }

    function getInitialCode(lang) {
        if (initialOldCode && initialOldCode.length > 0 && lang === initialOldLanguage) return initialOldCode;
        const saved = localStorage.getItem(storageKeyFor(lang));
        return saved !== null ? saved : languageConfig[lang].template;
    }

    function getEditorValue() {
        if (editor) return editor.getValue();
        return fallbackEditor.value;
    }

    function setEditorValue(value) {
        if (editor) {
            editor.setValue(value);
        } else {
            fallbackEditor.value = value;
        }
    }

    function applyLanguageToUi() {
        const config = languageConfig[currentLanguage];
        languageInput.value = currentLanguage;
        languageSelect.value = currentLanguage;
        document.getElementById('upload-dropzone-title').textContent = config.uploadLabel;
        document.getElementById('upload-dropzone-subtitle').textContent = config.uploadHint;
        document.getElementById('code-file').setAttribute('accept', config.accept);
        document.getElementById('reset-code-btn').title = `Reset to ${config.label} template`;
        document.getElementById('upload-mode-btn').textContent = 'Upload File';
        localStorage.setItem(`codejudge_problem_${problemId}_lang`, currentLanguage);
    }

    // Add Copy buttons to code blocks in the problem description
    document.querySelectorAll('#problem-prose pre').forEach((pre) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'copy-pre-btn';
        btn.textContent = 'Copy';
        btn.addEventListener('click', () => {
            const text = pre.innerText.replace(/Copy$/, '').trimEnd();
            navigator.clipboard.writeText(text);
            btn.textContent = 'Copied';
            setTimeout(() => { btn.textContent = 'Copy'; }, 1200);
        });
        pre.appendChild(btn);
    });

    // Initialize Monaco with graceful fallback
    try {
        const proxy = URL.createObjectURL(new Blob([`
            self.MonacoEnvironment = { baseUrl: 'https://cdnjs.cloudflare.com/ajax/libs/monaco-editor/0.52.2/min/' };
            importScripts('https://cdnjs.cloudflare.com/ajax/libs/monaco-editor/0.52.2/min/vs/base/worker/workerMain.js');
        `], { type: 'text/javascript' }));
        window.MonacoEnvironment = { getWorkerUrl: () => proxy };
        require.config({ paths: { vs: 'https://cdnjs.cloudflare.com/ajax/libs/monaco-editor/0.52.2/min/vs' } });

        require(['vs/editor/editor.main'], function () {
            editor = monaco.editor.create(document.getElementById('monaco-editor'), {
                value: getInitialCode(currentLanguage),
                language: languageConfig[currentLanguage].monaco,
                theme: 'vs-dark',
                minimap: { enabled: false },
                fontSize: initialFontSize,
                fontFamily: 'JetBrains Mono, monospace',
                fontLigatures: false,
                lineHeight: 22,
                padding: { top: 14, bottom: 14 },
                scrollBeyondLastLine: false,
                automaticLayout: true,
                roundedSelection: false,
                renderLineHighlight: 'line',
                cursorBlinking: 'solid',
                tabSize: 4,
                insertSpaces: true,
                overviewRulerBorder: false,
                scrollbar: { verticalScrollbarSize: 6, horizontalScrollbarSize: 6 }
            });

            editor.addCommand(monaco.KeyMod.CtrlCmd | monaco.KeyCode.Enter, () => submitAjax());
            editor.addCommand(monaco.KeyMod.CtrlCmd | monaco.KeyCode.Quote, () => runCustomCode());

            editor.onDidChangeModelContent(() => {
                localStorage.setItem(storageKeyFor(currentLanguage), editor.getValue());
            });

            changeEditorFontSize(document.getElementById('font-size-range').value || initialFontSize);
        }, function () {
            enableFallbackEditor();
        });
    } catch (err) {
        enableFallbackEditor();
    }

    function enableFallbackEditor() {
        document.getElementById('monaco-editor').style.display = 'none';
        fallbackEditor.style.display = 'block';
        fallbackEditor.value = getInitialCode(currentLanguage);
        fallbackEditor.style.fontSize = initialFontSize + 'px';
        fallbackEditor.addEventListener('input', () => {
            localStorage.setItem(storageKeyFor(currentLanguage), fallbackEditor.value);
        });
    }

    function changeEditorFontSize(size) {
        const px = Math.min(28, Math.max(10, parseInt(size, 10) || 13));
        const lineHeight = Math.round(px * 1.6);
        if (editor) editor.updateOptions({ fontSize: px, lineHeight: lineHeight });
        fallbackEditor.style.fontSize = px + 'px';
        fallbackEditor.style.lineHeight = lineHeight + 'px';
        const range = document.getElementById('font-size-range');
        const label = document.getElementById('font-size-value');
        if (range) range.value = String(px);
        if (label) label.textContent = px + 'px';
        localStorage.setItem(fontSizeStorageKey, String(px));
    }

    function setLanguage(lang) {
        if (!languageConfig[lang]) return;
        const previous = currentLanguage;
        if (editor) {
            localStorage.setItem(storageKeyFor(previous), editor.getValue());
        } else {
            localStorage.setItem(storageKeyFor(previous), fallbackEditor.value);
        }
        currentLanguage = lang;
        applyLanguageToUi();
        const nextValue = getInitialCode(currentLanguage);
        setEditorValue(nextValue);
        if (editor) {
            monaco.editor.setModelLanguage(editor.getModel(), languageConfig[currentLanguage].monaco);
        }
    }

    languageSelect.addEventListener('change', (e) => setLanguage(e.target.value));
    applyLanguageToUi();

    function setSubmissionMode(mode) {
        currentMode = mode === 'upload' ? 'upload' : 'editor';
        document.getElementById('submission-mode-input').value = currentMode;
        document.querySelectorAll('.mode-btn').forEach((btn) => {
            btn.classList.toggle('active', btn.dataset.mode === currentMode);
        });
        document.getElementById('editor-wrap').style.display = currentMode === 'editor' ? 'block' : 'none';
        document.getElementById('upload-panel').style.display = currentMode === 'upload' ? 'flex' : 'none';
        document.getElementById('reset-code-btn').style.display = currentMode === 'editor' ? 'inline-flex' : 'none';
        document.getElementById('font-size-control').style.display = currentMode === 'editor' ? 'inline-flex' : 'none';
        if (currentMode === 'editor' && editor) {
            editor.layout();
        }
    }
    setSubmissionMode(currentMode);
    changeEditorFontSize(initialFontSize);

    function handleSelectedFile(file) {
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (evt) {
            uploadedFileText = evt.target.result || '';
            const lines = uploadedFileText.split(/\r\n|\r|\n/).length;
            document.getElementById('file-name').textContent = file.name;
            document.getElementById('file-meta').textContent = `${(file.size / 1024).toFixed(1)} KB · ${lines} lines`;
            document.getElementById('upload-preview-code').textContent = uploadedFileText;
            document.getElementById('upload-preview-card').style.display = 'flex';
        };
        reader.readAsText(file);
    }

    const fileInput = document.getElementById('code-file');
    fileInput.addEventListener('change', (e) => handleSelectedFile(e.target.files[0]));

    const dropzone = document.getElementById('upload-dropzone');
    dropzone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropzone.classList.add('dragover');
    });
    dropzone.addEventListener('dragleave', () => dropzone.classList.remove('dragover'));
    dropzone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropzone.classList.remove('dragover');
        if (e.dataTransfer.files && e.dataTransfer.files[0]) {
            fileInput.files = e.dataTransfer.files;
            handleSelectedFile(e.dataTransfer.files[0]);
        }
    });

    function clearUploadedFile() {
        fileInput.value = '';
        uploadedFileText = '';
        document.getElementById('upload-preview-card').style.display = 'none';
    }

    function loadUploadedIntoEditor() {
        if (!uploadedFileText) return;
        setEditorValue(uploadedFileText);
        localStorage.setItem(storageKeyFor(currentLanguage), uploadedFileText);
        setSubmissionMode('editor');
    }

    function resetCode() {
        const label = languageConfig[currentLanguage].label;
        if (confirm(`Reset the ${label} editor to the default starter template?`)) {
            setEditorValue(languageConfig[currentLanguage].template);
            localStorage.removeItem(storageKeyFor(currentLanguage));
        }
    }

    function buildFormData(includeCustomInput) {
        const fd = new FormData();
        fd.append('_token', csrfToken);
        fd.append('language', currentLanguage);
        fd.append('submission_mode', currentMode);
        if (currentMode === 'upload' && fileInput.files && fileInput.files[0]) {
            fd.append('code_file', fileInput.files[0]);
        } else {
            fd.append('code', getEditorValue());
        }
        if (includeCustomInput) {
            fd.append('custom_input', document.getElementById('custom-input').value);
        }
        return fd;
    }

    function ensureConsoleExpanded() {
        const area = document.getElementById('console-area');
        if (area.classList.contains('collapsed')) {
            area.classList.remove('collapsed');
            document.getElementById('console-caret').innerHTML = '&#9662;';
            if (editor) editor.layout();
        }
    }

    function toggleConsole() {
        const area = document.getElementById('console-area');
        const collapsed = area.classList.toggle('collapsed');
        document.getElementById('console-caret').innerHTML = collapsed ? '&#9652;' : '&#9662;';
        if (editor) editor.layout();
    }

    function renderTestResult({ label, color, bg, runtimeMs, stdout, errorText, submissionUrl }) {
        ensureConsoleExpanded();
        switchBottomTab('result');
        document.getElementById('test-result-empty').style.display = 'none';
        const box = document.getElementById('test-result-box');
        box.style.display = 'flex';

        const pill = document.getElementById('result-status-pill');
        pill.textContent = label;
        pill.style.color = color;
        pill.style.background = bg;
        pill.style.borderColor = color + '55';

        document.getElementById('result-runtime').textContent = runtimeMs !== null && runtimeMs !== undefined ? `Runtime: ${runtimeMs} ms` : '';

        const link = document.getElementById('result-submission-link');
        if (submissionUrl) {
            link.href = submissionUrl;
            link.style.display = 'inline';
        } else {
            link.style.display = 'none';
        }

        const outWrap = document.getElementById('result-output-wrap');
        if (stdout !== undefined && stdout !== null && stdout !== '') {
            outWrap.style.display = 'block';
            document.getElementById('result-stdout').textContent = stdout;
        } else {
            outWrap.style.display = 'none';
        }

        const errWrap = document.getElementById('result-error-wrap');
        if (errorText) {
            errWrap.style.display = 'block';
            document.getElementById('result-error').textContent = errorText;
        } else {
            errWrap.style.display = 'none';
        }
    }

    async function runCustomCode() {
        const runBtn = document.getElementById('run-btn');
        runBtn.disabled = true;
        runBtn.textContent = 'Running...';

        try {
            const resp = await fetch(runUrl, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: buildFormData(true)
            });
            const data = await resp.json();

            if (!resp.ok) {
                renderTestResult({
                    label: 'ERROR',
                    color: '#EF4444',
                    bg: 'rgba(239,68,68,0.12)',
                    runtimeMs: null,
                    stdout: '',
                    errorText: data.message || 'Unable to run code.'
                });
                return;
            }

            const palette = {
                OK: ['#22C55E', 'rgba(34,197,94,0.12)', 'Executed'],
                CE: ['#A1A1AA', 'rgba(161,161,170,0.12)', 'Compile Error'],
                TLE: ['#F59E0B', 'rgba(245,158,11,0.12)', 'Time Limit Exceeded'],
                RTE: ['#EC4899', 'rgba(236,72,153,0.12)', 'Runtime Error']
            }[data.status] || ['#A1A1AA', 'rgba(161,161,170,0.12)', data.status];

            renderTestResult({
                label: palette[2],
                color: palette[0],
                bg: palette[1],
                runtimeMs: data.runtime_ms,
                stdout: data.stdout || (data.ok ? '(empty stdout)' : ''),
                errorText: data.error || data.stderr || null
            });
        } catch (err) {
            renderTestResult({
                label: 'ERROR',
                color: '#EF4444',
                bg: 'rgba(239,68,68,0.12)',
                runtimeMs: null,
                stdout: '',
                errorText: 'Network error while executing custom input.'
            });
        } finally {
            runBtn.disabled = false;
            runBtn.textContent = 'Run';
        }
    }

    async function submitAjax() {
        const submitBtn = document.getElementById('submit-btn');
        submitBtn.disabled = true;
        submitBtn.textContent = 'Judging...';
        submitBtn.style.opacity = '0.75';

        const banner = document.getElementById('live-verdict-banner');
        switchLeftTab('submissions');
        banner.style.display = 'block';
        banner.innerHTML = `<div style="display:flex; align-items:center; gap:8px; font-family:'JetBrains Mono',monospace; font-size:12px; color:#FF8533;"><span>&#9679;</span><span>Compiling and judging ${languageConfig[currentLanguage].label} solution...</span></div>`;

        try {
            const resp = await fetch(submitUrl, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: buildFormData(false)
            });
            const data = await resp.json();

            if (!resp.ok || !data.submission) {
                banner.innerHTML = `<div style="color:#F87171; font-size:13px;">${data.message || 'Submission failed.'}</div>`;
                return;
            }

            const s = data.submission;
            banner.innerHTML = `
                <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap;">
                    <div style="display:flex; align-items:center; gap:10px;">
                        <span class="verdict" style="color:${s.status_color}; background:${s.status_bg}; border-color:${s.status_color}44;">${s.status}</span>
                        <span class="tabular font-mono" style="font-size:12px; color:#A1A1AA;">${s.runtime_ms !== null ? s.runtime_ms + ' ms' : '—'}</span>
                    </div>
                    <a href="${s.url}" style="font-size:12px; color:#FF8533; font-family:'JetBrains Mono',monospace;">Submission #${s.id} &rarr;</a>
                </div>
                ${s.error_message ? `<pre style="margin:10px 0 0 0; padding:10px; background:#0E0E10; border:1px solid #2A2A30; border-radius:4px; font-size:12px; color:#FCA5A5; white-space:pre-wrap; word-break:break-word;">${escapeHtml(s.error_message)}</pre>` : ''}
            `;

            document.getElementById('submissions-empty').style.display = 'none';
            document.getElementById('submissions-table').style.display = 'table';
            const tbody = document.getElementById('submissions-tbody');
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td><a href="${s.url}"><span class="verdict" style="color:${s.status_color}; background:${s.status_bg}; border-color:${s.status_color}33;">${s.status}</span></a></td>
                <td style="font-family:'JetBrains Mono',monospace; font-size:12px; color:#A1A1AA;">${s.language}</td>
                <td class="tabular font-mono" style="font-size:12px; color:#A1A1AA;">${s.runtime_ms !== null ? s.runtime_ms + ' ms' : '—'}</td>
                <td style="font-size:12px; color:#71717A;">${s.created_at_human}</td>
            `;
            tbody.prepend(tr);

            renderTestResult({
                label: s.status,
                color: s.status_color,
                bg: s.status_bg,
                runtimeMs: s.runtime_ms,
                stdout: s.output || '',
                errorText: s.error_message || null,
                submissionUrl: s.url
            });
        } catch (err) {
            banner.innerHTML = `<div style="color:#F87171; font-size:13px;">Network error while submitting solution.</div>`;
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Submit';
            submitBtn.style.opacity = '1';
        }
    }

    function escapeHtml(str) {
        return String(str).replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
    }

    document.getElementById('submit-form').addEventListener('submit', function (e) {
        e.preventDefault();
        submitAjax();
    });

    function switchLeftTab(name) {
        document.querySelectorAll('[data-left-tab]').forEach(btn => btn.classList.toggle('active', btn.dataset.leftTab === name));
        document.getElementById('left-tab-description').style.display = name === 'description' ? 'block' : 'none';
        document.getElementById('left-tab-submissions').style.display = name === 'submissions' ? 'block' : 'none';
    }

    function switchBottomTab(name) {
        document.querySelectorAll('[data-bottom-tab]').forEach(btn => btn.classList.toggle('active', btn.dataset.bottomTab === name));
        document.getElementById('bottom-tab-testcase').style.display = name === 'testcase' ? 'block' : 'none';
        document.getElementById('bottom-tab-result').style.display = name === 'result' ? 'block' : 'none';
    }

    // Resizable horizontal split pane
    (function () {
        const gutter = document.getElementById('gutter');
        const workspace = document.getElementById('workspace');
        let dragging = false;

        gutter.addEventListener('mousedown', (e) => {
            dragging = true;
            gutter.classList.add('dragging');
            document.body.style.cursor = 'col-resize';
            document.body.style.userSelect = 'none';
            e.preventDefault();
        });

        window.addEventListener('mousemove', (e) => {
            if (!dragging) return;
            const rect = workspace.getBoundingClientRect();
            const min = 320;
            let left = e.clientX - rect.left;
            left = Math.max(min, Math.min(left, rect.width - min - 5));
            workspace.style.gridTemplateColumns = left + 'px 5px minmax(0, 1fr)';
            if (editor) editor.layout();
        });

        window.addEventListener('mouseup', () => {
            if (!dragging) return;
            dragging = false;
            gutter.classList.remove('dragging');
            document.body.style.cursor = '';
            document.body.style.userSelect = '';
            if (editor) editor.layout();
        });
    })();

    // Resizable vertical console pane
    (function () {
        const resizer = document.getElementById('console-resizer');
        const consoleArea = document.getElementById('console-area');
        const rightPane = consoleArea.parentElement;
        let dragging = false;

        resizer.addEventListener('mousedown', (e) => {
            dragging = true;
            resizer.classList.add('dragging');
            document.body.style.cursor = 'row-resize';
            document.body.style.userSelect = 'none';
            e.preventDefault();
        });

        window.addEventListener('mousemove', (e) => {
            if (!dragging) return;
            const rect = rightPane.getBoundingClientRect();
            let height = rect.bottom - e.clientY;
            height = Math.max(140, Math.min(height, rect.height - 180));
            consoleArea.classList.remove('collapsed');
            consoleArea.style.flex = `0 0 ${height}px`;
            if (editor) editor.layout();
        });

        window.addEventListener('mouseup', () => {
            if (!dragging) return;
            dragging = false;
            resizer.classList.remove('dragging');
            document.body.style.cursor = '';
            document.body.style.userSelect = '';
            if (editor) editor.layout();
        });
    })();

    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
            e.preventDefault();
            submitAjax();
        } else if ((e.ctrlKey || e.metaKey) && e.key === "'") {
            e.preventDefault();
            runCustomCode();
        }
    });
</script>
@endpush
