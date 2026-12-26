<?php

namespace App\Http\Controllers;

use App\Models\DeloadWeek;
use App\Models\Exercise;
use App\Models\Program;
use App\Models\ProgramItem;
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
        $weekStart = $targetDate->startOfWeek(CarbonImmutable::MONDAY);
        $weekEnd = $weekStart->addDays(6);
        $weekStartStr = $weekStart->format('Y-m-d');

        $deloadWeek = DeloadWeek::query()
            ->where('user_id', $user->id)
            ->whereDate('week_start_date', $weekStartStr)
            ->first();

        $activePrograms = Program::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->with(['items' => fn ($q) => $q->with('exercise')->orderBy('sort_order')->orderBy('id')])
            ->orderBy('id')
            ->get();

        $weekLogs = WorkoutLog::query()
            ->where('user_id', $user->id)
            ->whereDate('logged_for_date', '>=', $weekStartStr)
            ->whereDate('logged_for_date', '<=', $weekEnd->format('Y-m-d'))
            ->with('exercise')
            ->orderBy('logged_at')
            ->orderBy('id')
            ->get();

        $logsForDate = $weekLogs
            ->filter(fn (WorkoutLog $log) => $log->logged_for_date->format('Y-m-d') === $formattedDate)
            ->values();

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

        // Helper to count distinct dates logged this week per exercise
        $weekLoggedDatesByExercise = $weekLogs
            ->groupBy('exercise_id')
            ->map(fn ($group) => $group->map(fn (WorkoutLog $l) => $l->logged_for_date->format('Y-m-d'))->unique()->values()->all());

        $scheduledItems = [];
        $flexibleItems = [];
        $missedItemsThisWeek = [];

        $dayNames = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];

        foreach ($activePrograms as $program) {
            foreach ($program->items as $item) {
                if (! $item->exercise || $item->exercise->is_archived) {
                    continue;
                }

                $itemLogsToday = $logsForDate->filter(
                    fn (WorkoutLog $log) => $log->program_item_id === $item->id
                        || ($log->program_item_id === null && $log->exercise_id === $item->exercise_id)
                )->values();

                $buildPayload = function (?string $missedDayLabel = null) use ($item, $program, $pbsByExercise, $pbService, $user, $itemLogsToday, $weekLoggedDatesByExercise): array {
                    $completedDatesThisWeek = $weekLoggedDatesByExercise->get($item->exercise_id, []);

                    return [
                        'id' => $item->id,
                        'program_id' => $program->id,
                        'program_name' => $program->name,
                        'schedule_mode' => $item->schedule_mode ?? ProgramItem::SCHEDULE_FIXED,
                        'weekly_target_sessions' => $item->weekly_target_sessions,
                        'weekly_sessions_completed' => count($completedDatesThisWeek),
                        'missed_day_label' => $missedDayLabel,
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
                        'logged_sets' => $itemLogsToday->map(fn (WorkoutLog $log) => [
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
                };

                if ($item->isFlexible()) {
                    $flexibleItems[] = $buildPayload();
                    continue;
                }

                if ($item->runsOnIsoDay($isoDay)) {
                    $scheduledItems[] = $buildPayload();
                    continue;
                }

                // Check if this fixed item was missed on an earlier day of the current ISO week
                if (! $deloadWeek && $isoDay > 1) {
                    $completedDates = $weekLoggedDatesByExercise->get($item->exercise_id, []);
                    $missedDays = [];
                    for ($d = 1; $d < $isoDay; $d++) {
                        if ($item->runsOnIsoDay($d)) {
                            $pastDateStr = $weekStart->addDays($d - 1)->format('Y-m-d');
                            if (! in_array($pastDateStr, $completedDates, true)) {
                                $missedDays[] = $dayNames[$d];
                            }
                        }
                    }

                    if ($missedDays !== []) {
                        $missedItemsThisWeek[] = $buildPayload(implode(', ', $missedDays));
                    }
                }
            }
        }

        $allProgramItemsShown = array_merge($scheduledItems, $flexibleItems);
        $scheduledExerciseIds = collect($allProgramItemsShown)
            ->merge($missedItemsThisWeek)
            ->pluck('exercise.id')
            ->unique()
            ->all();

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
            'deload' => [
                'is_deload_week' => $deloadWeek !== null,
                'week_start_date' => $weekStartStr,
                'notes' => $deloadWeek?->notes,
            ],
            'scheduledItems' => $allProgramItemsShown,
            'missedItemsThisWeek' => $missedItemsThisWeek,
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
