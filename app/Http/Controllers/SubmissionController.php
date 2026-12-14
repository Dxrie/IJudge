<?php

namespace App\Http\Controllers;

use App\Models\Problem;
use App\Models\Submission;
use App\Services\JudgeService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubmissionController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $query = Submission::with(['problem', 'user'])->latest();

        if (!$user->is_admin) {
            $query->where('user_id', $user->id);
        }

        $submissions = $query->paginate(25);
        return view('submissions.index', compact('submissions'));
    }

    public function show(Submission $submission)
    {
        $user = auth()->user();
        if (!$user->is_admin && $submission->user_id !== $user->id) {
            abort(403);
        }
        $submission->load(['problem', 'user']);
        return view('submissions.show', compact('submission'));
    }

    public function store(Request $request, Problem $problem, JudgeService $judge)
    {
        $validated = $request->validate([
            'language' => ['required', Rule::in(['python', 'cpp', 'c', 'javascript'])],
            'code' => ['nullable', 'string', 'max:200000'],
            'code_file' => ['nullable', 'file', 'max:2048'],
        ]);

        $code = $validated['code'] ?? '';
        if ($request->hasFile('code_file')) {
            $code = file_get_contents($request->file('code_file')->getRealPath());
        }

        if (trim($code) === '') {
            return back()->withErrors(['code' => 'Please provide source code or upload a file.'])->withInput();
        }

        $submission = Submission::create([
            'user_id' => $request->user()->id,
            'problem_id' => $problem->id,
            'language' => $validated['language'],
            'code' => $code,
            'status' => 'Pending',
        ]);

        // Judge synchronously for simplicity (works for small deployments)
        $judge->judge($submission);

        return redirect()->route('submissions.show', $submission)
            ->with('status', 'Submission judged.');
    }
}
