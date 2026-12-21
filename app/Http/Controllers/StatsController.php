<?php

namespace App\Http\Controllers;

use App\Models\Exercise;
use App\Services\StatsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StatsController extends Controller
{
    public function __invoke(Request $request, StatsService $statsService): Response
    {
        $user = $request->user();

        $exercises = Exercise::query()
            ->where('user_id', $user->id)
            ->where(function ($q) {
                $q->where('is_archived', false)->orWhereHas('workoutLogs');
            })
            ->orderBy('is_archived')
            ->orderBy('name')
            ->get(['id', 'name', 'type', 'laterality', 'default_weight_kg', 'is_archived']);

        $selectedExercise = null;
        $requestedId = $request->integer('exercise_id');
        if ($requestedId > 0) {
            $selectedExercise = $exercises->firstWhere('id', $requestedId);
        }
        if (! $selectedExercise) {
            $selectedExercise = $exercises->first();
        }

        $stats = null;
        if ($selectedExercise) {
            $side = $request->string('side')->toString() ?: 'combined';
            if (! in_array($side, ['combined', 'left', 'right', 'split'], true)) {
                $side = 'combined';
            }
            $metric = $request->string('metric')->toString() === 'load' ? 'load' : 'volume';
            $barMonth = $request->string('bar_month')->toString() ?: null;

            $stats = $statsService->getExerciseStats($user, $selectedExercise, $side, $metric, $barMonth);
        }

        return Inertia::render('Stats', [
            'exercises' => $exercises->values()->all(),
            'stats' => $stats,
        ]);
    }
}
