<?php

namespace App\Http\Controllers;

use App\Models\Exercise;
use App\Models\ProgramItem;
use App\Models\WorkoutLog;
use App\Services\PersonalBestService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TimerController extends Controller
{
    public function __invoke(Request $request, Exercise $exercise, PersonalBestService $pbService): Response
    {
        $user = $request->user();
        abort_unless($exercise->user_id === $user->id, 403);

        $dateStr = $request->string('date')->toString();
        $targetDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)
            ? CarbonImmutable::parse($dateStr)->format('Y-m-d')
            : CarbonImmutable::today()->format('Y-m-d');

        $programItem = null;
        $programItemId = $request->integer('program_item_id');
        if ($programItemId > 0) {
            $item = ProgramItem::query()
                ->where('id', $programItemId)
                ->where('exercise_id', $exercise->id)
                ->whereHas('program', fn ($q) => $q->where('user_id', $user->id))
                ->with('program')
                ->first();

            if ($item) {
                $programItem = [
                    'id' => $item->id,
                    'program_name' => $item->program->name,
                    'target_sets' => $item->target_sets,
                    'target_duration_seconds' => $item->target_duration_seconds,
                    'target_weight_kg' => $item->target_weight_kg,
                ];
            }
        }

        $requestedSide = $request->string('side')->toString();
        $initialSide = $exercise->isUnilateral()
            ? (in_array($requestedSide, [WorkoutLog::SIDE_LEFT, WorkoutLog::SIDE_RIGHT], true) ? $requestedSide : WorkoutLog::SIDE_LEFT)
            : WorkoutLog::SIDE_BOTH;

        $loggedToday = WorkoutLog::query()
            ->where('user_id', $user->id)
            ->where('exercise_id', $exercise->id)
            ->whereDate('logged_for_date', $targetDate)
            ->orderBy('logged_at')
            ->orderBy('id')
            ->get()
            ->map(fn (WorkoutLog $log) => [
                'id' => $log->id,
                'side' => $log->side,
                'set_number' => $log->set_number,
                'duration_seconds' => $log->duration_seconds,
                'weight_kg' => $log->weight_kg,
                'is_pb' => $log->is_pb,
            ])
            ->all();

        $requestedReturnTo = $request->string('return_to')->toString();
        $returnTo = (str_starts_with($requestedReturnTo, '/') && ! str_starts_with($requestedReturnTo, '//'))
            ? $requestedReturnTo
            : '/today';

        return Inertia::render('Timer', [
            'exercise' => [
                'id' => $exercise->id,
                'name' => $exercise->name,
                'type' => $exercise->type,
                'laterality' => $exercise->laterality,
                'default_weight_kg' => $exercise->default_weight_kg,
                'target_duration_seconds' => $exercise->target_duration_seconds,
                'notes' => $exercise->notes,
            ],
            'programItem' => $programItem,
            'initialSide' => $initialSide,
            'date' => $targetDate,
            'pbs' => $pbService->getExercisePbs($user, $exercise),
            'loggedToday' => $loggedToday,
            'returnTo' => $returnTo,
        ]);
    }
}
