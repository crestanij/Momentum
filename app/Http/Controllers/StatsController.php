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

        $requestedId = $request->integer('exercise_id');
        $requestedView = $request->string('view')->toString();

        // Default to overview unless an explicit exercise_id or view=exercise is requested
        $view = ($requestedId > 0 || $requestedView === 'exercise') ? 'exercise' : 'overview';

        $selectedExercise = null;
        if ($requestedId > 0) {
            $selectedExercise = $exercises->firstWhere('id', $requestedId);
        }
        if (! $selectedExercise) {
            $selectedExercise = $exercises->first();
        }

        $stats = null;
        if ($selectedExercise && $view === 'exercise') {
            $side = $request->string('side')->toString() ?: 'combined';
            if (! in_array($side, ['combined', 'left', 'right', 'split'], true)) {
                $side = 'combined';
            }
            $metric = $request->string('metric')->toString() === 'load' ? 'load' : 'volume';
            $barMonth = $request->string('bar_month')->toString() ?: null;

            $stats = $statsService->getExerciseStats($user, $selectedExercise, $side, $metric, $barMonth);
        }

        $overview = $view === 'overview' ? $statsService->getGlobalOverview($user) : null;

        return Inertia::render('Stats', [
            'view' => $view,
            'exercises' => $exercises->values()->all(),
            'stats' => $stats,
            'overview' => $overview,
        ]);
    }
}
