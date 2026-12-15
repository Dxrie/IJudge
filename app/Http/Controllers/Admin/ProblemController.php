<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Problem;
use App\Services\ProblemDescriptionFormatter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProblemController extends Controller
{
    public function __construct(private ProblemDescriptionFormatter $formatter) {}

    /**
     * List all problems for administration.
     */
    public function index(): View
    {
        $problems = Problem::withCount(['submissions', 'testCases'])->latest()->get();

        return view('admin.problems.index', compact('problems'));
    }

    /**
     * Show the create problem form.
     */
    public function create(): View
    {
        return view('admin.problems.create');
    }

    /**
     * Store a new problem and its hidden judge test cases.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $slug = $this->resolveUniqueSlug($data['slug'] ?? null, $data['title']);

        $problem = Problem::create([
            'title' => $data['title'],
            'slug' => $slug,
            'difficulty' => $data['difficulty'],
            'time_limit' => $data['time_limit'],
            'memory_limit' => $data['memory_limit'],
            'description' => $this->formatter->format($data['description']),
            'input_mode' => $data['input_mode'] ?? Problem::INPUT_MODE_STDIN,
            'is_visible' => $request->boolean('is_visible'),
            'created_by' => $request->user()->id,
        ]);

        $this->syncTestCases($problem, $request);

        return redirect()->route('admin.problems.index')->with('status', 'Problem created.');
    }

    /**
     * Show the edit problem form.
     */
    public function edit(Problem $problem): View
    {
        $problem->load('testCases');

        return view('admin.problems.edit', compact('problem'));
    }

    /**
     * Update an existing problem and its hidden judge test cases.
     */
    public function update(Request $request, Problem $problem): RedirectResponse
    {
        $data = $this->validated($request, $problem->id);
        $slug = $this->resolveUniqueSlug($data['slug'] ?? null, $data['title'], $problem->id);

        $problem->update([
            'title' => $data['title'],
            'slug' => $slug,
            'difficulty' => $data['difficulty'],
            'time_limit' => $data['time_limit'],
            'memory_limit' => $data['memory_limit'],
            'description' => $this->formatter->format($data['description']),
            'input_mode' => $data['input_mode'] ?? Problem::INPUT_MODE_STDIN,
            'is_visible' => $request->boolean('is_visible'),
        ]);

        $this->syncTestCases($problem, $request);

        return redirect()->route('admin.problems.index')->with('status', 'Problem updated.');
    }

    /**
     * Delete a problem and its cascaded test cases and submissions.
     */
    public function destroy(Problem $problem): RedirectResponse
    {
        $problem->delete();

        return redirect()->route('admin.problems.index')->with('status', 'Problem deleted.');
    }

    /**
     * Validate problem metadata, rich-text description, and hidden test cases.
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?int $problemId = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('problems', 'slug')->ignore($problemId)],
            'difficulty' => ['required', Rule::in(['easy', 'medium', 'hard'])],
            'time_limit' => ['required', 'integer', 'min:100', 'max:10000'],
            'memory_limit' => ['required', 'integer', 'min:32', 'max:1024'],
            'description' => ['required', 'string'],
            'input_mode' => ['nullable', Rule::in(Problem::inputModes())],
            'is_visible' => ['nullable'],
            'test_cases' => ['nullable', 'array'],
            'test_cases.*.input' => ['nullable', 'string'],
            'test_cases.*.expected_output' => ['nullable', 'string'],
        ]);
    }

    /**
     * Generate a unique URL slug from input or problem title.
     */
    private function resolveUniqueSlug(?string $slug, string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($slug ?: $title);
        if ($base === '') {
            $base = 'problem';
        }

        $candidate = $base;
        $suffix = 2;

        while (
            Problem::query()
                ->where('slug', $candidate)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $candidate = $base.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    /**
     * Replace all hidden judge test cases for a problem.
     */
    private function syncTestCases(Problem $problem, Request $request): void
    {
        $problem->testCases()->delete();
        $cases = $request->input('test_cases', []);
        $order = 0;

        foreach ($cases as $case) {
            $input = str_replace("\r", '', (string) ($case['input'] ?? ''));
            $expected = str_replace("\r", '', (string) ($case['expected_output'] ?? ''));
            if (trim($input) === '' && trim($expected) === '') {
                continue;
            }

            $problem->testCases()->create([
                'input' => $input,
                'expected_output' => $expected,
                'is_sample' => false,
                'sort_order' => $order++,
            ]);
        }
    }
}
