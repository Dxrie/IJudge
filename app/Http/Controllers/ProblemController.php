<?php

namespace App\Http\Controllers;

use App\Models\Problem;

class ProblemController extends Controller
{
    public function index()
    {
        $problems = Problem::query()
            ->when(!auth()->user()?->is_admin, fn($q) => $q->where('is_visible', true))
            ->withCount('submissions')
            ->orderBy('created_at', 'desc')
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

    public function show(Problem $problem)
    {
        if (!$problem->is_visible && !auth()->user()?->is_admin) {
            abort(404);
        }

        $problem->load('testCases');
        $submissions = auth()->check()
            ? $problem->submissions()->where('user_id', auth()->id())->latest()->limit(10)->get()
            : collect();

        return view('problems.show', compact('problem', 'submissions'));
    }
}
