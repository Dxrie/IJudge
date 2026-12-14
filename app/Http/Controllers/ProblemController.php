<?php

namespace App\Http\Controllers;

use App\Models\Problem;
use Illuminate\View\View;

class ProblemController extends Controller
{
    /**
     * Display the problem list with solve/attempt status for the authenticated user.
     */
    public function index(): View
    {
        $problems = Problem::query()
            ->when(! auth()->user()?->is_admin, fn ($query) => $query->where('is_visible', true))
            ->withCount('submissions')
            ->orderBy('id')
            ->get();

        $solvedIds = auth()->user()
            ->submissions()
            ->where('status', 'AC')
            ->pluck('problem_id')
            ->unique()
            ->toArray();

        $attemptedIds = auth()->user()
            ->submissions()
            ->where('status', '!=', 'AC')
            ->pluck('problem_id')
            ->unique()
            ->toArray();

        return view('problems.index', compact('problems', 'solvedIds', 'attemptedIds'));
    }

    /**
     * Display the split-pane LeetCode-style workspace for a problem without exposing hidden test cases.
     */
    public function show(Problem $problem): View
    {
        if (! $problem->is_visible && ! auth()->user()?->is_admin) {
            abort(404);
        }

        $submissions = auth()->check()
            ? $problem->submissions()->where('user_id', auth()->id())->latest()->limit(15)->get()
            : collect();

        $problemList = Problem::query()
            ->when(! auth()->user()?->is_admin, fn ($query) => $query->where('is_visible', true))
            ->orderBy('id')
            ->get(['id', 'title', 'slug', 'difficulty']);

        $problemCodeIndex = $problemList->search(fn (Problem $item): bool => $item->id === $problem->id);
        $problemCode = $problemCodeIndex !== false ? Problem::letterCode((int) $problemCodeIndex) : 'A';

        return view('problems.show', compact('problem', 'submissions', 'problemCode'));
    }
}
