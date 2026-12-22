<?php

namespace App\Http\Controllers;

use App\Models\Exercise;
use App\Models\Program;
use App\Models\WorkoutLog;
use App\Services\PersonalBestService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TodayController extends Controller
{
    public function __invoke(Request $request, PersonalBestService $pbService): Response
    {
        $user = $request->user();
        $dateStr = $request->string('date')->toString();
        $targetDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)
            ? CarbonImmutable::parse($dateStr)
            : CarbonImmutable::today();

        $isoDay = $targetDate->dayOfWeekIso;
        $formattedDate = $targetDate->format('Y-m-d');

        $activePrograms = Program::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->with(['items' => fn ($q) => $q->with('exercise')->orderBy('sort_order')->orderBy('id')])
            ->orderBy('id')
            ->get();

        $logsForDate = WorkoutLog::query()
            ->where('user_id', $user->id)
            ->whereDate('logged_for_date', $formattedDate)
            ->with('exercise')
            ->orderBy('logged_at')
            ->orderBy('id')
            ->get();

        $allExercises = Exercise::query()
            ->where('user_id', $user->id)
            ->where('is_archived', false)
            ->orderBy('name')
            ->get();

        $recentExerciseIds = WorkoutLog::query()
            ->where('user_id', $user->id)
            ->orderByDesc('logged_at')
            ->limit(40)
            ->pluck('exercise_id')
            ->unique()
            ->values()
            ->take(8)
            ->all();

        // Precompute PBs for all user's active exercises
        $pbsByExercise = [];
        foreach ($allExercises as $exercise) {
            $pbsByExercise[$exercise->id] = $pbService->getExercisePbs($user, $exercise);
        }

        $scheduledItems = [];
        foreach ($activePrograms as $program) {
            foreach ($program->items as $item) {
                if (! $item->exercise || $item->exercise->is_archived) {
                    continue;
                }
                if (! $item->runsOnIsoDay($isoDay)) {
                    continue;
                }

                $itemLogs = $logsForDate->filter(
                    fn (WorkoutLog $log) => $log->program_item_id === $item->id
                        || ($log->program_item_id === null && $log->exercise_id === $item->exercise_id)
                )->values();

                $scheduledItems[] = [
                    'id' => $item->id,
                    'program_id' => $program->id,
                    'program_name' => $program->name,
                    'exercise' => [
                        'id' => $item->exercise->id,
                        'name' => $item->exercise->name,
                        'type' => $item->exercise->type,
                        'laterality' => $item->exercise->laterality,
                        'default_weight_kg' => $item->exercise->default_weight_kg,
                        'target_duration_seconds' => $item->exercise->target_duration_seconds,
                        'notes' => $item->exercise->notes,
                    ],
                    'target_sets' => $item->target_sets,
                    'target_reps' => $item->target_reps,
                    'target_duration_seconds' => $item->target_duration_seconds,
                    'target_weight_kg' => $item->target_weight_kg,
                    'pbs' => $pbsByExercise[$item->exercise->id] ?? $pbService->getExercisePbs($user, $item->exercise),
                    'logged_sets' => $itemLogs->map(fn (WorkoutLog $log) => [
                        'id' => $log->id,
                        'side' => $log->side,
                        'set_number' => $log->set_number,
                        'reps' => $log->reps,
                        'duration_seconds' => $log->duration_seconds,
                        'weight_kg' => $log->weight_kg,
                        'is_pb' => $log->is_pb,
                        'logged_at' => $log->logged_at->toIso8601String(),
                    ])->all(),
                ];
            }
        }

        $scheduledExerciseIds = collect($scheduledItems)->pluck('exercise.id')->unique()->all();

        $extraLogsToday = $logsForDate
            ->filter(fn (WorkoutLog $log) => ! in_array($log->exercise_id, $scheduledExerciseIds, true))
            ->groupBy('exercise_id')
            ->map(function ($group) use ($pbsByExercise) {
                $first = $group->first();

                return [
                    'exercise' => [
                        'id' => $first->exercise->id,
                        'name' => $first->exercise->name,
                        'type' => $first->exercise->type,
                        'laterality' => $first->exercise->laterality,
                        'default_weight_kg' => $first->exercise->default_weight_kg,
                        'target_duration_seconds' => $first->exercise->target_duration_seconds,
                    ],
                    'pbs' => $pbsByExercise[$first->exercise->id] ?? [],
                    'logged_sets' => $group->values()->map(fn (WorkoutLog $log) => [
                        'id' => $log->id,
                        'side' => $log->side,
                        'set_number' => $log->set_number,
                        'reps' => $log->reps,
                        'duration_seconds' => $log->duration_seconds,
                        'weight_kg' => $log->weight_kg,
                        'is_pb' => $log->is_pb,
                    ])->all(),
                ];
            })
            ->values()
            ->all();

        $freeLogsMap = $logsForDate
            ->groupBy('exercise_id')
            ->map(fn ($group) => $group->values()->map(fn (WorkoutLog $log) => [
                'id' => $log->id,
                'side' => $log->side,
                'set_number' => $log->set_number,
                'reps' => $log->reps,
                'duration_seconds' => $log->duration_seconds,
                'weight_kg' => $log->weight_kg,
                'is_pb' => $log->is_pb,
            ])->all())
            ->all();

        return Inertia::render('Today', [
            'date' => $formattedDate,
            'dateLabel' => $targetDate->isToday() ? 'Today' : $targetDate->format('D, M j'),
            'dayName' => $targetDate->format('l'),
            'mode' => $request->string('mode')->toString() === 'free' ? 'free' : 'program',
            'scheduledItems' => $scheduledItems,
            'extraLogsToday' => $extraLogsToday,
            'exercises' => $allExercises->map(fn (Exercise $ex) => [
                'id' => $ex->id,
                'name' => $ex->name,
                'type' => $ex->type,
                'laterality' => $ex->laterality,
                'default_weight_kg' => $ex->default_weight_kg,
                'target_duration_seconds' => $ex->target_duration_seconds,
                'notes' => $ex->notes,
                'pbs' => $pbsByExercise[$ex->id] ?? [],
                'logged_today' => $freeLogsMap[$ex->id] ?? [],
            ])->all(),
            'recentExerciseIds' => $recentExerciseIds,
            'hasActivePrograms' => $activePrograms->isNotEmpty(),
        ]);
    }
}
