<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Problem;
use App\Services\ProblemDescriptionFormatter;
use App\Services\ProblemImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class ProblemImportController extends Controller
{
    public function __construct(
        private ProblemDescriptionFormatter $formatter,
        private ProblemImportService $importer,
    ) {}

    /**
     * Show the YAML challenge upload form.
     */
    public function showImportForm(): View
    {
        return view('admin.problems.import');
    }

    /**
     * Download a commented YAML template admins can give to an AI to fill in.
     */
    public function downloadTemplate(): Response
    {
        return response($this->importer->template(), 200, [
            'Content-Type' => 'text/yaml; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="problem-template.yml"',
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * Parse an uploaded YAML challenge and create the problem with its hidden test cases.
     */
    public function import(Request $request): RedirectResponse
    {
        $upload = $request->validate([
            'problem_file' => ['required', 'file', 'max:2048', 'extensions:yml,yaml,txt'],
        ]);

        $contents = file_get_contents($upload['problem_file']->getRealPath());
        if ($contents === false) {
            return back()->withErrors(['problem_file' => 'The uploaded file could not be read.']);
        }

        try {
            $parsed = $this->importer->parse($contents);
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['problem_file' => $exception->getMessage()]);
        }

        $validator = Validator::make($parsed, [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('problems', 'slug')],
            'difficulty' => ['required', Rule::in(['easy', 'medium', 'hard'])],
            'time_limit' => ['required', 'integer', 'min:100', 'max:10000'],
            'memory_limit' => ['required', 'integer', 'min:32', 'max:1024'],
            'description' => ['required', 'string'],
            'input_mode' => ['required', Rule::in(Problem::inputModes())],
            'is_visible' => ['required', 'boolean'],
            'test_cases' => ['required', 'array', 'min:1'],
            'test_cases.*.input' => ['nullable', 'string'],
            'test_cases.*.expected_output' => ['nullable', 'string'],
        ]);

        $data = $validator->validate();

        $problem = Problem::create([
            'title' => $data['title'],
            'slug' => $this->importer->resolveUniqueSlug($data['slug'] ?? null, $data['title']),
            'difficulty' => $data['difficulty'],
            'time_limit' => $data['time_limit'],
            'memory_limit' => $data['memory_limit'],
            'description' => $this->formatter->format($data['description']),
            'input_mode' => $data['input_mode'],
            'is_visible' => $data['is_visible'],
            'created_by' => $request->user()->id,
        ]);

        foreach ($data['test_cases'] as $index => $case) {
            $problem->testCases()->create([
                'input' => $case['input'],
                'expected_output' => $case['expected_output'],
                'is_sample' => false,
                'sort_order' => $index,
            ]);
        }

        return redirect()->route('admin.problems.edit', $problem)
            ->with('status', 'Problem imported from YAML. Review the details below.');
    }
}
