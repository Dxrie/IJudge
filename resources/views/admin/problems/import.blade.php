@extends('layouts.app')

@section('content')
<div style="max-width:960px; margin:0 auto; padding:28px 24px;">
    <div style="margin-bottom:20px;">
        <a href="{{ route('admin.problems.index') }}" style="font-size:13px; color:#A1A1AA; display:inline-flex; align-items:center; gap:6px; margin-bottom:14px;">
            <span style="color:#71717A;">&larr;</span> Back to problems
        </a>
        <p style="margin:0 0 6px 0; font-size:12px; color:#71717A; font-family:'JetBrains Mono',monospace; letter-spacing:0.04em; text-transform:uppercase;">Administration</p>
        <h1 style="margin:0; font-size:24px; font-weight:600; letter-spacing:-0.02em; color:#F4F4F5;">Import Problem from YAML</h1>
        <p style="margin:8px 0 0 0; color:#A1A1AA; font-size:14px;">Download the template, fill it in (or ask an AI to fill it in), then upload it to create the problem and its hidden test cases.</p>
    </div>

    @if($errors->any())
        <div class="flash flash-error" style="margin:0 0 16px 0;">
            <div style="font-weight:500; margin-bottom:4px;">Please fix the following:</div>
            <ul style="margin:0; padding-left:18px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="panel" style="margin-bottom:16px;">
        <div class="panel-header">
            <span style="font-size:13px; font-weight:500; color:#F4F4F5;">1. Download the Template</span>
        </div>
        <div class="panel-body" style="display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap;">
            <div style="color:#A1A1AA; font-size:13px; line-height:1.6;">
                The template includes every supported field: title, difficulty, limits, input mode, Markdown description, and hidden test cases.
            </div>
            <a href="{{ route('admin.problems.template') }}" class="btn-secondary">Download problem-template.yml</a>
        </div>
    </div>

    <div class="panel">
        <div class="panel-header">
            <span style="font-size:13px; font-weight:500; color:#F4F4F5;">2. Upload the Filled YAML</span>
        </div>
        <div class="panel-body">
            <form method="POST" action="{{ route('admin.problems.import.store') }}" enctype="multipart/form-data" style="display:flex; flex-direction:column; gap:14px;">
                @csrf
                <div>
                    <label for="problem_file">YAML file (.yml, .yaml, or .txt)</label>
                    <input id="problem_file" type="file" name="problem_file" accept=".yml,.yaml,.txt" required>
                </div>
                <div style="font-size:12px; color:#71717A; line-height:1.6;">
                    Descriptions may use Markdown (headings, bold, inline code, fenced code blocks, lists, links) or HTML. Both are converted to safe HTML for the problem page.
                </div>
                <div style="display:flex; align-items:center; justify-content:flex-end; gap:10px;">
                    <a href="{{ route('admin.problems.index') }}" class="btn-secondary">Cancel</a>
                    <button type="submit" class="btn-primary">Import Problem</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
