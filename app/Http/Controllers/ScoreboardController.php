<?php

namespace App\Http\Controllers;

use App\Models\Problem;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ScoreboardController extends Controller
{
    private const int PENALTY_PER_WRONG_ATTEMPT_MINUTES = 20;

    /**
     * Display the DOMjudge-style matrix scoreboard across all visible problems.
     */
    public function index(): View
    {
        $problems = Problem::query()
            ->where('is_visible', true)
            ->orderBy('id')
            ->get()
            ->values();

        $users = User::query()
            ->where('is_admin', false)
            ->orderBy('name')
            ->get();

        $visibleProblemIds = $problems->pluck('id')->all();

        $submissions = Submission::query()
            ->whereIn('problem_id', $visibleProblemIds)
            ->whereIn('user_id', $users->pluck('id')->all())
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        // First Blood: earliest AC submission ID per problem
        $firstBloodIds = [];
        foreach ($submissions as $submission) {
            if ($submission->status === 'AC' && ! isset($firstBloodIds[$submission->problem_id])) {
                $firstBloodIds[$submission->problem_id] = $submission->id;
            }
        }

        $grouped = $submissions->groupBy(fn (Submission $sub): string => $sub->user_id.':'.$sub->problem_id);

        $rows = [];
        foreach ($users as $user) {
            $solvedCount = 0;
            $totalPenalty = 0;
            $lastSolveTimestamp = 0;
            $cells = [];

            foreach ($problems as $problem) {
                $key = $user->id.':'.$problem->id;
                $userProblemSubs = $grouped->get($key, collect());

                $wrongAttempts = 0;
                $solvedSubmission = null;

                foreach ($userProblemSubs as $sub) {
                    if ($sub->status === 'AC') {
                        $solvedSubmission = $sub;
                        break;
                    }

                    if ($sub->status !== 'CE' && $sub->status !== 'Pending' && $sub->status !== 'Judging') {
                        $wrongAttempts++;
                    }
                }

                if ($solvedSubmission !== null) {
                    $solvedCount++;
                    $baseTime = $problem->created_at instanceof Carbon ? $problem->created_at : now();
                    $solveMinutes = max(1, (int) $baseTime->diffInMinutes($solvedSubmission->created_at));
                    $penaltyForProblem = $solveMinutes + ($wrongAttempts * self::PENALTY_PER_WRONG_ATTEMPT_MINUTES);
                    $totalPenalty += $penaltyForProblem;
                    $lastSolveTimestamp = max($lastSolveTimestamp, $solvedSubmission->created_at->timestamp);

                    $cells[$problem->id] = [
                        'state' => 'solved',
                        'first_blood' => ($firstBloodIds[$problem->id] ?? null) === $solvedSubmission->id,
                        'tries' => $wrongAttempts + 1,
                        'runtime_ms' => $solvedSubmission->runtime_ms ?? 0,
                        'minutes' => $solveMinutes,
                    ];
                } elseif ($userProblemSubs->isNotEmpty()) {
                    $cells[$problem->id] = [
                        'state' => 'attempted',
                        'first_blood' => false,
                        'tries' => $userProblemSubs->count(),
                        'runtime_ms' => null,
                        'minutes' => null,
                    ];
                } else {
                    $cells[$problem->id] = [
                        'state' => 'untouched',
                        'first_blood' => false,
                        'tries' => 0,
                        'runtime_ms' => null,
                        'minutes' => null,
                    ];
                }
            }

            $rows[] = [
                'user' => $user,
                'solved' => $solvedCount,
                'penalty' => $totalPenalty,
                'last_solve_ts' => $lastSolveTimestamp,
                'cells' => $cells,
            ];
        }

        usort($rows, function (array $a, array $b): int {
            if ($a['solved'] !== $b['solved']) {
                return $b['solved'] <=> $a['solved'];
            }
            if ($a['penalty'] !== $b['penalty']) {
                return $a['penalty'] <=> $b['penalty'];
            }
            if ($a['last_solve_ts'] !== $b['last_solve_ts']) {
                return $a['last_solve_ts'] <=> $b['last_solve_ts'];
            }

            return strcmp($a['user']->name, $b['user']->name);
        });

        return view('scoreboard.index', compact('problems', 'rows'));
    }
}
