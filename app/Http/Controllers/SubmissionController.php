<?php

namespace App\Http\Controllers;

use App\Models\Problem;
use App\Models\Submission;
use App\Services\JudgeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubmissionController extends Controller
{
    /**
     * Display the paginated list of submissions (all for admins, own for players).
     */
    public function index(): View
    {
        $user = auth()->user();
        $query = Submission::with(['problem', 'user'])->latest();

        if (! $user->is_admin) {
            $query->where('user_id', $user->id);
        }

        $submissions = $query->paginate(25);

        return view('submissions.index', compact('submissions'));
    }

    /**
     * Display a single submission verdict and source code (plus admin-only debug telemetry).
     */
    public function show(Submission $submission): View
    {
        $user = auth()->user();
        if (! $user->is_admin && $submission->user_id !== $user->id) {
            abort(403);
        }

        $submission->load(['problem', 'user']);
        $debugResults = $user->is_admin ? $submission->debug_results : null;

        return view('submissions.show', compact('submission', 'debugResults'));
    }

    /**
     * Rejudge a submission with optional full-case debug mode (Admin only).
     */
    public function rejudge(Request $request, Submission $submission, JudgeService $judge): RedirectResponse
    {
        if (! $request->user()?->is_admin) {
            abort(403);
        }

        $debugAll = $request->boolean('debug_all');
        $judge->judge($submission, stopOnFailure: ! $debugAll);

        return redirect()
            ->route('submissions.show', $submission)
            ->with('status', $debugAll ? 'Submission rejudged across all test cases for debugging.' : 'Submission rejudged.');
    }

    /**
     * Delete any player's submission (Admin only).
     */
    public function destroy(Request $request, Submission $submission): RedirectResponse
    {
        if (! $request->user()?->is_admin) {
            abort(403);
        }

        $submission->delete();

        return redirect()
            ->route('submissions.index')
            ->with('status', 'Submission deleted.');
    }

    /**
     * Run the player's code against custom stdin (never touches hidden test cases).
     */
    public function run(Request $request, Problem $problem, JudgeService $judge): JsonResponse
    {
        if (! $problem->is_visible && ! $request->user()?->is_admin) {
            abort(404);
        }

        $validated = $this->validateSourcePayload($request, includeCustomInput: true);
        $code = $this->extractSourceCode($request, $validated);

        if ($code === null) {
            return response()->json([
                'ok' => false,
                'message' => 'Please write source code in the editor or upload a source file.',
            ], 422);
        }

        $result = $judge->runCustom(
            $code,
            (string) ($validated['custom_input'] ?? ''),
            (int) $problem->time_limit,
            (string) $validated['language'],
            (string) ($problem->input_mode ?? Problem::INPUT_MODE_STDIN)
        );

        return response()->json($result);
    }

    /**
     * Submit and judge a solution against the problem's hidden test cases.
     */
    public function store(Request $request, Problem $problem, JudgeService $judge): RedirectResponse|JsonResponse
    {
        if (! $problem->is_visible && ! $request->user()?->is_admin) {
            abort(404);
        }

        $validated = $this->validateSourcePayload($request);
        $code = $this->extractSourceCode($request, $validated);

        if ($code === null) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Please provide source code in the editor or upload a source file.',
                    'errors' => ['code' => ['Please provide source code in the editor or upload a source file.']],
                ], 422);
            }

            return back()->withErrors(['code' => 'Please provide source code in the editor or upload a source file.'])->withInput();
        }

        $submission = Submission::create([
            'user_id' => $request->user()->id,
            'problem_id' => $problem->id,
            'language' => (string) $validated['language'],
            'code' => $code,
            'status' => 'Pending',
        ]);

        $judge->judge($submission);
        $submission->refresh();

        if ($request->expectsJson()) {
            return response()->json([
                'submission' => [
                    'id' => $submission->id,
                    'status' => $submission->status,
                    'status_color' => $submission->statusColor(),
                    'status_bg' => $submission->statusBg(),
                    'language' => strtoupper($submission->language),
                    'runtime_ms' => $submission->runtime_ms,
                    'error_message' => $submission->error_message,
                    'output' => $submission->status === 'AC' ? $submission->output : null,
                    'created_at_human' => $submission->created_at->diffForHumans(),
                    'url' => route('submissions.show', $submission),
                ],
            ]);
        }

        return redirect()->route('submissions.show', $submission)
            ->with('status', 'Submission judged.');
    }

    /**
     * Validate submission or custom run request payload.
     *
     * @return array{language: string, submission_mode?: ?string, code?: ?string, custom_input?: ?string}
     */
    private function validateSourcePayload(Request $request, bool $includeCustomInput = false): array
    {
        $rules = [
            'language' => ['required', Rule::in(JudgeService::supportedLanguages())],
            'submission_mode' => ['nullable', Rule::in(['editor', 'upload'])],
            'code' => ['nullable', 'string', 'max:200000'],
            'code_file' => ['nullable', 'file', 'max:2048'],
        ];

        if ($includeCustomInput) {
            $rules['custom_input'] = ['nullable', 'string', 'max:65536'];
        }

        return $request->validate($rules);
    }

    /**
     * Resolve source code from uploaded file or editor input depending on mode.
     *
     * @param  array{submission_mode?: ?string, code?: ?string}  $validated
     */
    private function extractSourceCode(Request $request, array $validated): ?string
    {
        $mode = $validated['submission_mode'] ?? 'editor';
        $code = '';

        if ($mode === 'upload') {
            if ($request->hasFile('code_file')) {
                $code = (string) file_get_contents($request->file('code_file')->getRealPath());
            } elseif (! empty($validated['code'])) {
                $code = (string) $validated['code'];
            }
        } else {
            $code = (string) ($validated['code'] ?? '');
            if (trim($code) === '' && $request->hasFile('code_file')) {
                $code = (string) file_get_contents($request->file('code_file')->getRealPath());
            }
        }

        if (trim($code) === '') {
            return null;
        }

        return $code;
    }
}
