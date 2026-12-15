@php
    $isEdit = isset($problem);
    $action = $isEdit ? route('admin.problems.update', $problem) : route('admin.problems.store');
    $inputMode = old('input_mode', $problem->input_mode ?? App\Models\Problem::INPUT_MODE_STDIN);
    $inputSourceLabel = $inputMode === App\Models\Problem::INPUT_MODE_FILE
        ? App\Models\Problem::INPUT_FILE_NAME
        : 'stdin';
    $testCases = old('test_cases');
    if ($testCases === null) {
        $testCases = $isEdit ? $problem->testCases->map(fn($tc) => ['input' => $tc->input, 'expected_output' => $tc->expected_output])->values()->toArray() : [];
    }
@endphp

<form method="POST" action="{{ $action }}" style="display:flex; flex-direction:column; gap:16px;">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    <div class="panel">
        <div class="panel-header">
            <span style="font-size:13px; font-weight:500; color:#F4F4F5;">Problem Details</span>
        </div>
        <div class="panel-body" style="display:flex; flex-direction:column; gap:16px;">
            <div style="display:grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr) minmax(0, 1fr); gap:16px;">
                <div>
                    <label for="title">Title</label>
                    <input id="title" type="text" name="title" value="{{ old('title', $problem->title ?? '') }}" required placeholder="e.g. Two Sum">
                </div>
                <div>
                    <label for="slug">Slug (optional)</label>
                    <input id="slug" type="text" name="slug" value="{{ old('slug', $problem->slug ?? '') }}" placeholder="two-sum">
                </div>
                <div>
                    <label for="input_mode">Input Mode</label>
                    <select id="input_mode" name="input_mode">
                        <option value="stdin" {{ $inputMode === App\Models\Problem::INPUT_MODE_STDIN ? 'selected' : '' }}>Standard input (stdin)</option>
                        <option value="file" {{ $inputMode === App\Models\Problem::INPUT_MODE_FILE ? 'selected' : '' }}>File ({{ App\Models\Problem::INPUT_FILE_NAME }})</option>
                    </select>
                </div>
            </div>

            <div style="display:grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap:16px;">
                <div>
                    <label for="difficulty">Difficulty</label>
                    <select id="difficulty" name="difficulty" required>
                        @foreach(['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard'] as $value => $label)
                            <option value="{{ $value }}" {{ old('difficulty', $problem->difficulty ?? 'easy') === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="time_limit">Time Limit (ms)</label>
                    <input id="time_limit" type="number" name="time_limit" min="100" max="10000" value="{{ old('time_limit', $problem->time_limit ?? 1000) }}" required>
                </div>
                <div>
                    <label for="memory_limit">Memory Limit (MB)</label>
                    <input id="memory_limit" type="number" name="memory_limit" min="32" max="1024" value="{{ old('memory_limit', $problem->memory_limit ?? 256) }}" required>
                </div>
                <div style="display:flex; align-items:flex-end; padding-bottom:10px;">
                    <label style="display:flex; align-items:center; gap:8px; margin:0; cursor:pointer; color:#D4D4D8; font-size:13px;">
                        <input type="checkbox" name="is_visible" value="1" style="width:14px; height:14px; accent-color:#FF6B00;" {{ old('is_visible', $problem->is_visible ?? true) ? 'checked' : '' }}>
                        <span>Visible to players</span>
                    </label>
                </div>
            </div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-header">
            <div>
                <span style="font-size:13px; font-weight:500; color:#F4F4F5;">Problem Description</span>
                <span style="margin-left:10px; font-size:12px; color:#71717A;">Rich text (Quill) — supports headings, inline code, code blocks, lists, and sample I/O</span>
            </div>
        </div>
        <div class="panel-body">
            <input id="description" type="hidden" name="description" value="{{ old('description', $problem->description ?? '') }}">
            <div data-quill-editor data-input-id="description" data-placeholder="Write the problem statement. Include sample test cases, constraints, and examples here using code blocks."></div>
            <p style="margin:10px 0 0 0; font-size:12px; color:#71717A; line-height:1.6;">
                Include sample test cases in the problem description above (using code blocks). Hidden judge test cases below are never shown to players.
            </p>
        </div>
    </div>

    <div class="panel">
        <div class="panel-header">
            <div>
                <span style="font-size:13px; font-weight:500; color:#F4F4F5;">Judge Test Cases (Hidden)</span>
                <span style="margin-left:10px; font-size:12px; color:#71717A;">Input follows the Input Mode above (stdin or {{ App\Models\Problem::INPUT_FILE_NAME }}). Never exposed to players.</span>
            </div>
            <button type="button" class="btn-secondary" onclick="addTestCase()" style="padding:6px 10px; font-size:12px;">Add test case</button>
        </div>
        <div class="panel-body" id="test-cases-container" style="display:flex; flex-direction:column; gap:12px;">
            @forelse($testCases as $i => $tc)
                <div class="test-case-row" style="border:1px solid #222226; border-radius:6px; background:#0E0E10; overflow:hidden;">
                    <div style="display:flex; align-items:center; justify-content:space-between; padding:10px 12px; background:#161619; border-bottom:1px solid #222226;">
                        <span style="font-size:12px; color:#A1A1AA; font-family:'JetBrains Mono',monospace;">Case <span class="case-number">{{ $i + 1 }}</span></span>
                        <button type="button" class="btn-ghost" onclick="removeTestCase(this)" style="padding:4px 8px; font-size:12px; color:#F87171;">Remove</button>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; padding:12px;">
                        <div>
                            <label class="test-input-label">Input ({{ $inputSourceLabel }})</label>
                            <textarea name="test_cases[{{ $i }}][input]" rows="5" style="font-family:'JetBrains Mono',monospace; font-size:12px; line-height:1.6; resize:vertical;">{{ $tc['input'] ?? '' }}</textarea>
                        </div>
                        <div>
                            <label>Expected Output (stdout)</label>
                            <textarea name="test_cases[{{ $i }}][expected_output]" rows="5" style="font-family:'JetBrains Mono',monospace; font-size:12px; line-height:1.6; resize:vertical;">{{ $tc['expected_output'] ?? '' }}</textarea>
                        </div>
                    </div>
                </div>
            @empty
                <div id="no-test-cases" style="padding:20px; text-align:center; color:#71717A; font-size:13px; border:1px dashed #2A2A30; border-radius:6px;">
                    No test cases yet. Add at least one to enable automatic C judging.
                </div>
            @endforelse
        </div>
    </div>

    <div style="display:flex; align-items:center; justify-content:flex-end; gap:10px; padding-bottom:24px;">
        <a href="{{ route('admin.problems.index') }}" class="btn-secondary">Cancel</a>
        <button type="submit" class="btn-primary">{{ $isEdit ? 'Save Changes' : 'Create Problem' }}</button>
    </div>
</form>

@push('scripts')
<script>
const inputFileName = @json(App\Models\Problem::INPUT_FILE_NAME);

function updateInputModeLabels() {
    const inputMode = document.getElementById('input_mode').value;
    const label = inputMode === 'file' ? `Input (${inputFileName})` : 'Input (stdin)';
    document.querySelectorAll('.test-input-label').forEach((el) => {
        el.textContent = label;
    });
}

document.getElementById('input_mode').addEventListener('change', updateInputModeLabels);
updateInputModeLabels();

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
                    <label class="test-input-label">Input (stdin)</label>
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
    updateInputModeLabels();
}
function removeTestCase(btn) {
    btn.closest('.test-case-row').remove();
    renumberCases();
    const container = document.getElementById('test-cases-container');
    if (container.querySelectorAll('.test-case-row').length === 0) {
        container.insertAdjacentHTML('beforeend', '<div id="no-test-cases" style="padding:20px; text-align:center; color:#71717A; font-size:13px; border:1px dashed #2A2A30; border-radius:6px;">No test cases yet. Add at least one to enable automatic C judging.</div>');
    }
}
function renumberCases() {
    document.querySelectorAll('#test-cases-container .test-case-row').forEach((row, i) => {
        row.querySelector('.case-number').textContent = i + 1;
        row.querySelectorAll('textarea').forEach((t) => {
            t.name = t.name.replace(/test_cases\[\d+\]/, `test_cases[${i}]`);
        });
    });
}
</script>
@endpush
