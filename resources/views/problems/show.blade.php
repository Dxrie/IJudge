@extends('layouts.app', ['bodyClass' => 'workspace-body', 'mainClass' => 'workspace-main'])

@push('head')
<style>
    .workspace-body { height: 100vh; overflow: hidden; }
    .workspace-main { height: calc(100vh - 48px); overflow: hidden; padding: 0; }
    .workspace {
        height: 100%;
        display: grid;
        grid-template-columns: minmax(0, 1fr) 6px minmax(0, 1fr);
        background: #0A0A0B;
    }
    .pane { min-width: 0; min-height: 0; overflow: hidden; display: flex; flex-direction: column; }
    .pane-scroll { overflow: auto; min-height: 0; flex: 1; }
    .gutter {
        background: #1A1A1E; cursor: col-resize; position: relative;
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
    .section-label {
        font-size: 12px; font-weight: 500; color: #71717A; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.04em;
    }
    .prose { color: #D4D4D8; font-size: 15px; line-height: 1.7; max-width: 68ch; }
    .prose p { margin: 0 0 1em 0; }
    .prose p:last-child { margin-bottom: 0; }
    .prose h1, .prose h2, .prose h3 { color: #F4F4F5; font-weight: 600; letter-spacing: -0.02em; margin: 1.4em 0 0.6em 0; line-height: 1.3; }
    .prose h1 { font-size: 20px; }
    .prose h2 { font-size: 17px; }
    .prose h3 { font-size: 15px; }
    .prose ul, .prose ol { margin: 0.6em 0 1em 1.25em; padding: 0; }
    .prose li { margin: 0.35em 0; }
    .prose pre {
        background: #0E0E10; border: 1px solid #2A2A30; border-radius: 4px; padding: 14px 16px;
        overflow: auto; font-family: 'JetBrains Mono', monospace; font-size: 13px; line-height: 1.6; color: #E4E4E7;
        margin: 1em 0;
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
        height: 42px; display: flex; align-items: center; justify-content: space-between; gap: 12px;
        padding: 0 12px; background: #161619; border-bottom: 1px solid #222226; flex: none;
    }
    .editor-wrap { flex: 1; min-height: 0; position: relative; background: #121214; }
    #monaco-editor { position: absolute; inset: 0; }
    .console-panel {
        border-top: 1px solid #222226; background: #121214; display: flex; flex-direction: column; min-height: 0;
    }
    .console-resizer { height: 5px; background: #1A1A1E; cursor: row-resize; flex: none; }
    .console-resizer:hover { background: #FF6B00; }
    .console-body { padding: 12px; overflow: auto; flex: 1; min-height: 0; }
    .action-footer {
        height: 48px; border-top: 1px solid #222226; background: #161619;
        display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 0 12px; flex: none;
    }
    .select-sm {
        background: #0E0E10; border: 1px solid #2A2A30; color: #F4F4F5; border-radius: 4px;
        padding: 6px 10px; font-size: 12px; font-family: 'JetBrains Mono', monospace; outline: none; width: auto;
    }
    .select-sm:focus { border-color: #FF6B00; box-shadow: 0 0 0 2px rgba(255,107,0,0.2); }
    .right-split { display:flex; flex-direction:column; min-height:0; height:100%; }
    .editor-area { display:flex; flex-direction:column; min-height:0; flex: 1 1 60%; }
    .console-area { display:flex; flex-direction:column; min-height:0; flex: 0 0 220px; }
    @media (max-width: 1000px) {
        .workspace-body { height: auto; overflow: auto; }
        .workspace-main { height: auto; overflow: visible; }
        .workspace { grid-template-columns: 1fr; height: auto; }
        .gutter { display: none; }
        .pane { min-height: 50vh; }
        .editor-wrap { min-height: 420px; position: relative; }
        #monaco-editor { position: absolute; }
    }
</style>
@endpush

@section('content')
<div class="workspace" id="workspace">
    {{-- Left Pane: Problem Description --}}
    <div class="pane" style="background:#121214; border-right:1px solid #222226;">
        <div class="tab-bar">
            <button class="tab-btn active" data-left-tab="description" onclick="switchLeftTab('description')">Description</button>
            <button class="tab-btn" data-left-tab="submissions" onclick="switchLeftTab('submissions')">Submissions</button>
        </div>

        <div id="left-tab-description" class="pane-scroll" style="padding:24px 24px 32px 24px;">
            <div style="margin-bottom:20px; padding-bottom:20px; border-bottom:1px solid #222226;">
                <div style="display:flex; align-items:center; gap:10px; margin-bottom:10px;">
                    <span style="font-family:'JetBrains Mono',monospace; font-size:12px; color:#71717A;">Problem</span>
                    <span style="color:{{ $problem->difficultyColor() }}; font-size:13px; font-weight:600;">{{ $problem->difficultyLabel() }}</span>
                </div>
                <h1 style="margin:0 0 14px 0; font-size:20px; font-weight:600; letter-spacing:-0.02em; color:#F4F4F5; line-height:1.3;">{{ $problem->title }}</h1>
                <div style="display:flex; flex-wrap:wrap; gap:8px;">
                    <span class="problem-meta-pill"><span style="color:#71717A;">Time</span> {{ number_format($problem->time_limit / 1000, 1) }}s</span>
                    <span class="problem-meta-pill"><span style="color:#71717A;">Memory</span> {{ $problem->memory_limit }} MB</span>
                </div>
            </div>

            <div class="prose">
                {!! $problem->description !!}
            </div>
        </div>

        <div id="left-tab-submissions" class="pane-scroll" style="display:none; padding:0;">
            @if($submissions->isEmpty())
                <div class="empty-state" style="padding-top:64px;">
                    <div class="empty-title">No submissions yet</div>
                    <div>Your submissions for this problem will appear here.</div>
                </div>
            @else
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Status</th>
                            <th>Language</th>
                            <th>Runtime</th>
                            <th>When</th>
                        </tr>
                    </thead>
                    <tbody>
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
                                <td style="font-family:'JetBrains Mono',monospace; font-size:12px; color:#A1A1AA; font-variant-numeric:tabular-nums;">
                                    {{ $sub->runtime_ms !== null ? $sub->runtime_ms . ' ms' : '—' }}
                                </td>
                                <td style="font-size:12px; color:#71717A;">{{ $sub->created_at->diffForHumans() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    <div class="gutter" id="gutter"></div>

    {{-- Right Pane: Editor + Console --}}
    <div class="pane" style="background:#121214; min-width:0;">
        <form id="submit-form" method="POST" action="{{ route('problems.submit', $problem) }}" enctype="multipart/form-data" class="right-split">
            @csrf
            <div class="editor-area" id="editor-area">
                <div class="editor-header">
                    <div style="display:flex; align-items:center; gap:10px;">
                        <span style="font-size:12px; color:#71717A;">Language</span>
                        <select name="language" id="language-select" class="select-sm">
                            <option value="python" {{ old('language', 'python') === 'python' ? 'selected' : '' }}>Python 3</option>
                            <option value="cpp" {{ old('language') === 'cpp' ? 'selected' : '' }}>C++ (GCC)</option>
                            <option value="c" {{ old('language') === 'c' ? 'selected' : '' }}>C (GCC)</option>
                            <option value="javascript" {{ old('language') === 'javascript' ? 'selected' : '' }}>JavaScript (Node)</option>
                        </select>
                    </div>
                    <div style="display:flex; align-items:center; gap:8px;">
                        <label class="btn-secondary" style="margin:0; cursor:pointer; padding:6px 10px; font-size:12px;">
                            Upload file
                            <input type="file" name="code_file" id="code-file" accept=".py,.cpp,.cc,.c,.js,.txt" style="display:none;">
                        </label>
                        <button type="button" class="btn-ghost" onclick="resetCode()" title="Reset to template" style="padding:6px 8px; font-size:12px;">Reset</button>
                    </div>
                </div>
                <div class="editor-wrap">
                    <div id="monaco-editor"></div>
                </div>
                <textarea name="code" id="code-input" style="display:none;">{{ old('code') }}</textarea>
            </div>

            <div class="console-area" id="console-area">
                <div class="console-resizer" id="console-resizer" title="Drag to resize"></div>
                <div class="tab-bar" style="height:38px;">
                    <button type="button" class="tab-btn active" data-bottom-tab="custom" onclick="switchBottomTab('custom')">Custom Input</button>
                    <button type="button" class="tab-btn" data-bottom-tab="notes" onclick="switchBottomTab('notes')">Notes</button>
                    <div style="margin-left:auto; display:flex; align-items:center; padding-bottom:6px;">
                        <span id="file-name" style="font-size:11px; color:#71717A; font-family:'JetBrains Mono',monospace;"></span>
                    </div>
                </div>
                <div id="bottom-tab-custom" class="console-body">
                    <label for="custom-input" style="margin-bottom:8px;">stdin (for local reference)</label>
                    <textarea id="custom-input" style="min-height:110px; resize:vertical; font-family:'JetBrains Mono',monospace; font-size:12px; line-height:1.6;" placeholder="Optional: paste sample input here while working. Test cases are defined in the problem description."></textarea>
                    <p style="margin:10px 0 0 0; font-size:12px; color:#71717A; line-height:1.6;">
                        Hidden test cases are used for judging. Sample cases, if any, are included in the problem description.
                    </p>
                </div>
                <div id="bottom-tab-notes" class="console-body" style="display:none;">
                    <div style="font-size:13px; color:#A1A1AA; line-height:1.7;">
                        <p style="margin:0 0 10px 0; color:#D4D4D8;"><span style="color:#F4F4F5; font-weight:500;">How to submit</span></p>
                        <ul style="margin:0; padding-left:18px;">
                            <li>Write your solution in the editor, or use <span style="color:#F4F4F5;">Upload file</span>.</li>
                            <li>If a file is uploaded, its contents will be submitted.</li>
                            <li>Use the language selector to match your code.</li>
                            <li>Verdicts: <span style="color:#22C55E;">AC</span>, <span style="color:#EF4444;">WA</span>, <span style="color:#F59E0B;">TLE</span>, <span style="color:#EC4899;">RTE</span>, <span style="color:#A1A1AA;">CE</span>.</li>
                        </ul>
                    </div>
                </div>
                <div class="action-footer">
                    <div style="font-size:12px; color:#71717A; font-family:'JetBrains Mono',monospace;">
                        Ctrl/Cmd + Enter to submit
                    </div>
                    <div style="display:flex; align-items:center; gap:8px;">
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
    const templates = {
        python: `# Read input from stdin\n# Example:\n# import sys\n# data = sys.stdin.read().strip()\n\ndef solve():\n    pass\n\nif __name__ == "__main__":\n    solve()\n`,
        cpp: `#include <bits/stdc++.h>\nusing namespace std;\n\nint main() {\n    ios::sync_with_stdio(false);\n    cin.tie(NULL);\n\n    // your solution here\n\n    return 0;\n}\n`,
        c: `#include <stdio.h>\n#include <stdlib.h>\n#include <string.h>\n\nint main(void) {\n    /* your solution here */\n    return 0;\n}\n`,
        javascript: `'use strict';\n\nconst fs = require('fs');\n\nfunction main() {\n  const input = fs.readFileSync(0, 'utf8').trim();\n  // your solution here\n}\n\nmain();\n`
    };

    const languageMap = {
        python: 'python',
        cpp: 'cpp',
        c: 'c',
        javascript: 'javascript'
    };

    let editor;
    const initialCode = @json(old('code'));
    const serverLanguage = @json(old('language', 'python'));
    const storageKey = `codejudge_problem_{{ $problem->id }}_code`;
    const storageLangKey = `codejudge_problem_{{ $problem->id }}_lang`;

    function getInitialLanguage() {
        return serverLanguage || localStorage.getItem(storageLangKey) || 'python';
    }

    function getInitialCode(lang) {
        if (initialCode && initialCode.length > 0) return initialCode;
        const saved = localStorage.getItem(storageKey + '_' + lang);
        return saved !== null ? saved : (templates[lang] || '');
    }

    const proxy = URL.createObjectURL(new Blob([`
        self.MonacoEnvironment = { baseUrl: 'https://cdnjs.cloudflare.com/ajax/libs/monaco-editor/0.52.2/min/' };
        importScripts('https://cdnjs.cloudflare.com/ajax/libs/monaco-editor/0.52.2/min/vs/base/worker/workerMain.js');
    `], { type: 'text/javascript' }));
    window.MonacoEnvironment = { getWorkerUrl: () => proxy };
    require.config({ paths: { vs: 'https://cdnjs.cloudflare.com/ajax/libs/monaco-editor/0.52.2/min/vs' } });

    require(['vs/editor/editor.main'], function () {
        const lang = getInitialLanguage();
        document.getElementById('language-select').value = lang;
        editor = monaco.editor.create(document.getElementById('monaco-editor'), {
            value: getInitialCode(lang),
            language: languageMap[lang] || 'python',
            theme: 'vs-dark',
            minimap: { enabled: false },
            fontSize: 13,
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

        editor.addCommand(monaco.KeyMod.CtrlCmd | monaco.KeyCode.Enter, function () {
            document.getElementById('submit-form').requestSubmit();
        });

        editor.onDidChangeModelContent(() => {
            const currentLang = document.getElementById('language-select').value;
            localStorage.setItem(storageKey + '_' + currentLang, editor.getValue());
        });
    });

    document.getElementById('language-select').addEventListener('change', function (e) {
        const lang = e.target.value;
        localStorage.setItem(storageLangKey, lang);
        if (!editor) return;
        const model = editor.getModel();
        monaco.editor.setModelLanguage(model, languageMap[lang] || 'plaintext');
        const saved = localStorage.getItem(storageKey + '_' + lang);
        if (saved !== null) {
            editor.setValue(saved);
        } else {
            editor.setValue(templates[lang] || '');
        }
    });

    document.getElementById('submit-form').addEventListener('submit', function () {
        if (editor) {
            document.getElementById('code-input').value = editor.getValue();
        }
        const btn = document.getElementById('submit-btn');
        btn.disabled = true;
        btn.textContent = 'Submitting...';
        btn.style.opacity = '0.7';
    });

    document.getElementById('code-file').addEventListener('change', function (e) {
        const file = e.target.files[0];
        if (!file) return;
        document.getElementById('file-name').textContent = file.name;
        const reader = new FileReader();
        reader.onload = function (evt) {
            if (editor) editor.setValue(evt.target.result);
        };
        reader.readAsText(file);

        const ext = file.name.split('.').pop().toLowerCase();
        const extMap = { py: 'python', cpp: 'cpp', cc: 'cpp', c: 'c', js: 'javascript' };
        if (extMap[ext]) {
            document.getElementById('language-select').value = extMap[ext];
            document.getElementById('language-select').dispatchEvent(new Event('change'));
            // re-set value after language change template swap
            setTimeout(() => { if (editor) editor.setValue(evt.target.result); }, 0);
        }
    });

    function resetCode() {
        const lang = document.getElementById('language-select').value;
        if (editor && confirm('Reset editor to the default template for this language?')) {
            editor.setValue(templates[lang] || '');
            localStorage.removeItem(storageKey + '_' + lang);
        }
    }

    function switchLeftTab(name) {
        document.querySelectorAll('[data-left-tab]').forEach(btn => btn.classList.toggle('active', btn.dataset.leftTab === name));
        document.getElementById('left-tab-description').style.display = name === 'description' ? 'block' : 'none';
        document.getElementById('left-tab-submissions').style.display = name === 'submissions' ? 'block' : 'none';
    }

    function switchBottomTab(name) {
        document.querySelectorAll('[data-bottom-tab]').forEach(btn => btn.classList.toggle('active', btn.dataset.bottomTab === name));
        document.getElementById('bottom-tab-custom').style.display = name === 'custom' ? 'block' : 'none';
        document.getElementById('bottom-tab-notes').style.display = name === 'notes' ? 'block' : 'none';
    }

    // Resizable split pane (horizontal)
    (function () {
        const gutter = document.getElementById('gutter');
        const workspace = document.getElementById('workspace');
        let dragging = false;

        gutter.addEventListener('mousedown', function (e) {
            dragging = true;
            gutter.classList.add('dragging');
            document.body.style.cursor = 'col-resize';
            document.body.style.userSelect = 'none';
            e.preventDefault();
        });

        window.addEventListener('mousemove', function (e) {
            if (!dragging) return;
            const rect = workspace.getBoundingClientRect();
            const min = 320;
            let left = e.clientX - rect.left;
            left = Math.max(min, Math.min(left, rect.width - min - 6));
            workspace.style.gridTemplateColumns = left + 'px 6px minmax(0, 1fr)';
            if (editor) editor.layout();
        });

        window.addEventListener('mouseup', function () {
            if (!dragging) return;
            dragging = false;
            gutter.classList.remove('dragging');
            document.body.style.cursor = '';
            document.body.style.userSelect = '';
            if (editor) editor.layout();
        });
    })();

    // Keyboard shortcut Ctrl/Cmd+Enter handled in Monaco; also handle globally
    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
            e.preventDefault();
            document.getElementById('submit-form').requestSubmit();
        }
    });
</script>
@endpush
