<?php

namespace App\Http\Controllers;

use App\Models\Exercise;
use App\Models\WorkoutLog;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HistoryController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $dateStr = $request->string('date')->toString();
        $selectedDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)
            ? CarbonImmutable::parse($dateStr)
            : null;

        $monthStr = $request->string('month')->toString();
        $selectedMonth = preg_match('/^\d{4}-\d{2}$/', $monthStr)
            ? CarbonImmutable::createFromFormat('!Y-m', $monthStr)->startOfMonth()
            : ($selectedDate ? $selectedDate->startOfMonth() : CarbonImmutable::today()->startOfMonth());

        $monthStart = $selectedMonth->startOfMonth()->format('Y-m-d');
        $monthEnd = $selectedMonth->endOfMonth()->format('Y-m-d');

        $logsQuery = WorkoutLog::query()
            ->where('user_id', $user->id)
            ->with(['exercise', 'programItem.program'])
            ->orderByDesc('logged_for_date')
            ->orderBy('exercise_id')
            ->orderBy('side')
            ->orderBy('set_number')
            ->orderBy('id');

        if ($selectedDate) {
            $logsQuery->whereDate('logged_for_date', $selectedDate->format('Y-m-d'));
        } else {
            $logsQuery
                ->whereDate('logged_for_date', '>=', $monthStart)
                ->whereDate('logged_for_date', '<=', $monthEnd);
        }

        $logs = $logsQuery->get();

        // Active dates in the viewed month for calendar dots
        $activeDatesInMonth = WorkoutLog::query()
            ->where('user_id', $user->id)
            ->whereDate('logged_for_date', '>=', $monthStart)
            ->whereDate('logged_for_date', '<=', $monthEnd)
            ->selectRaw('DATE(logged_for_date) as d, COUNT(*) as sets_count')
            ->groupBy('d')
            ->orderBy('d')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->d => (int) $row->sets_count])
            ->all();

        $days = $logs
            ->groupBy(fn (WorkoutLog $log) => $log->logged_for_date->format('Y-m-d'))
            ->map(function ($dayLogs, string $date) {
                $exercises = $dayLogs
                    ->groupBy('exercise_id')
                    ->map(function ($exLogs) {
                        $first = $exLogs->first();

                        return [
                            'exercise' => [
                                'id' => $first->exercise->id,
                                'name' => $first->exercise->name,
                                'type' => $first->exercise->type,
                                'laterality' => $first->exercise->laterality,
                            ],
                            'sets' => $exLogs->values()->map(fn (WorkoutLog $log) => [
                                'id' => $log->id,
                                'side' => $log->side,
                                'set_number' => $log->set_number,
                                'reps' => $log->reps,
                                'duration_seconds' => $log->duration_seconds,
                                'weight_kg' => $log->weight_kg,
                                'is_pb' => $log->is_pb,
                                'notes' => $log->notes,
                                'program_name' => $log->programItem?->program?->name,
                                'logged_at' => $log->logged_at->toIso8601String(),
                            ])->all(),
                        ];
                    })
                    ->values()
                    ->all();

                return [
                    'date' => $date,
                    'label' => CarbonImmutable::parse($date)->format('l, M j, Y'),
                    'total_sets' => $dayLogs->count(),
                    'pb_count' => $dayLogs->where('is_pb', true)->count(),
                    'exercises' => $exercises,
                ];
            })
            ->values()
            ->all();

        $allExercises = Exercise::query()
            ->where('user_id', $user->id)
            ->where('is_archived', false)
            ->orderBy('name')
            ->get(['id', 'name', 'type', 'laterality', 'default_weight_kg']);

        return Inertia::render('History', [
            'selectedDate' => $selectedDate?->format('Y-m-d'),
            'selectedMonth' => $selectedMonth->format('Y-m'),
            'selectedMonthLabel' => $selectedMonth->format('F Y'),
            'activeDatesInMonth' => $activeDatesInMonth,
            'days' => $days,
            'exercises' => $allExercises,
        ]);
    }
}
