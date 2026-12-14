<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Problem;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProblemController extends Controller
{
    public function index()
    {
        $problems = Problem::withCount('submissions')->latest()->get();
        return view('admin.problems.index', compact('problems'));
    }

    public function create()
    {
        return view('admin.problems.create');
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $problem = Problem::create([
            'title' => $data['title'],
            'slug' => $data['slug'] ?: Str::slug($data['title']),
            'difficulty' => $data['difficulty'],
            'time_limit' => $data['time_limit'],
            'memory_limit' => $data['memory_limit'],
            'description' => $data['description'],
            'is_visible' => $request->boolean('is_visible'),
            'created_by' => $request->user()->id,
        ]);

        $this->syncTestCases($problem, $request);

        return redirect()->route('admin.problems.index')->with('status', 'Problem created.');
    }

    public function edit(Problem $problem)
    {
        $problem->load('testCases');
        return view('admin.problems.edit', compact('problem'));
    }

    public function update(Request $request, Problem $problem)
    {
        $data = $this->validated($request, $problem->id);
        $problem->update([
            'title' => $data['title'],
            'slug' => $data['slug'] ?: Str::slug($data['title']),
            'difficulty' => $data['difficulty'],
            'time_limit' => $data['time_limit'],
            'memory_limit' => $data['memory_limit'],
            'description' => $data['description'],
            'is_visible' => $request->boolean('is_visible'),
        ]);

        $this->syncTestCases($problem, $request);

        return redirect()->route('admin.problems.index')->with('status', 'Problem updated.');
    }

    public function destroy(Problem $problem)
    {
        $problem->delete();
        return redirect()->route('admin.problems.index')->with('status', 'Problem deleted.');
    }

    private function validated(Request $request, ?int $problemId = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('problems', 'slug')->ignore($problemId)],
            'difficulty' => ['required', Rule::in(['easy', 'medium', 'hard'])],
            'time_limit' => ['required', 'integer', 'min:100', 'max:10000'],
            'memory_limit' => ['required', 'integer', 'min:32', 'max:1024'],
            'description' => ['required', 'string'],
            'is_visible' => ['nullable'],
            'test_cases' => ['nullable', 'array'],
            'test_cases.*.input' => ['nullable', 'string'],
            'test_cases.*.expected_output' => ['nullable', 'string'],
        ]);
    }

    private function syncTestCases(Problem $problem, Request $request): void
    {
        $problem->testCases()->delete();
        $cases = $request->input('test_cases', []);
        $order = 0;
        foreach ($cases as $case) {
            $input = $case['input'] ?? '';
            $expected = $case['expected_output'] ?? '';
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
