<?php

namespace App\Http\Controllers;

use App\Models\Exercise;
use App\Models\ProgramItem;
use App\Models\WorkoutLog;
use App\Services\PersonalBestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WorkoutLogController extends Controller
{
    public function store(Request $request, PersonalBestService $pbService): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'exercise_id' => [
                'required',
                Rule::exists('exercises', 'id')->where(fn ($q) => $q->where('user_id', $user->id)),
            ],
            'program_item_id' => ['nullable', 'integer'],
            'logged_for_date' => ['nullable', 'date_format:Y-m-d'],
            'side' => ['nullable', Rule::in([WorkoutLog::SIDE_BOTH, WorkoutLog::SIDE_LEFT, WorkoutLog::SIDE_RIGHT])],
            'set_number' => ['nullable', 'integer', 'min:1', 'max:100'],
            'reps' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'duration_seconds' => ['nullable', 'integer', 'min:1', 'max:14400'],
            'weight_kg' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $exercise = Exercise::query()
            ->where('user_id', $user->id)
            ->findOrFail($validated['exercise_id']);

        $programItemId = null;
        if (! empty($validated['program_item_id'])) {
            $item = ProgramItem::query()
                ->where('id', $validated['program_item_id'])
                ->where('exercise_id', $exercise->id)
                ->whereHas('program', fn ($q) => $q->where('user_id', $user->id))
                ->first();
            $programItemId = $item?->id;
        }

        $side = $exercise->isUnilateral()
            ? (in_array($validated['side'] ?? '', [WorkoutLog::SIDE_LEFT, WorkoutLog::SIDE_RIGHT], true) ? $validated['side'] : WorkoutLog::SIDE_LEFT)
            : WorkoutLog::SIDE_BOTH;

        $loggedDate = $validated['logged_for_date'] ?? now()->toDateString();
        $weightKg = (float) ($validated['weight_kg'] ?? 0);

        $reps = null;
        $durationSeconds = null;
        if ($exercise->isTimed()) {
            $durationSeconds = (int) ($validated['duration_seconds'] ?? 0);
            if ($durationSeconds < 1) {
                return back()->withErrors(['duration_seconds' => 'Duration must be at least 1 second.']);
            }
        } else {
            $reps = (int) ($validated['reps'] ?? 0);
            if ($reps < 1) {
                return back()->withErrors(['reps' => 'Reps must be at least 1.']);
            }
        }

        $setNumber = $validated['set_number'] ?? (
            ((int) WorkoutLog::query()
                ->where('user_id', $user->id)
                ->where('exercise_id', $exercise->id)
                ->whereDate('logged_for_date', $loggedDate)
                ->where('side', $side)
                ->max('set_number')) + 1
        );

        $pbEval = $pbService->evaluateCandidateLog($user, $exercise, $side, $reps, $durationSeconds, $weightKg);

        WorkoutLog::create([
            'user_id' => $user->id,
            'exercise_id' => $exercise->id,
            'program_item_id' => $programItemId,
            'logged_for_date' => $loggedDate,
            'logged_at' => now(),
            'side' => $side,
            'set_number' => $setNumber,
            'reps' => $reps,
            'duration_seconds' => $durationSeconds,
            'weight_kg' => $weightKg,
            'is_pb' => $pbEval['is_pb'],
            'notes' => $validated['notes'] ?? null,
        ]);

        $pbService->recomputeSidePbs($user->id, $exercise, $side);

        $msg = $pbEval['is_pb']
            ? "New PB logged ({$pbEval['reason']})!"
            : 'Set logged.';

        return back()->with('status', $msg);
    }

    public function update(Request $request, WorkoutLog $workoutLog, PersonalBestService $pbService): RedirectResponse
    {
        abort_unless($workoutLog->user_id === $request->user()->id, 403);
        $workoutLog->load('exercise');

        $validated = $request->validate([
            'logged_for_date' => ['sometimes', 'date_format:Y-m-d'],
            'side' => ['sometimes', Rule::in([WorkoutLog::SIDE_BOTH, WorkoutLog::SIDE_LEFT, WorkoutLog::SIDE_RIGHT])],
            'set_number' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'reps' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'duration_seconds' => ['nullable', 'integer', 'min:1', 'max:14400'],
            'weight_kg' => ['required', 'numeric', 'min:0', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $oldSide = $workoutLog->side;
        $newSide = $workoutLog->exercise->isUnilateral()
            ? ($validated['side'] ?? $oldSide)
            : WorkoutLog::SIDE_BOTH;

        $workoutLog->update([
            'logged_for_date' => $validated['logged_for_date'] ?? $workoutLog->logged_for_date->format('Y-m-d'),
            'side' => $newSide,
            'set_number' => $validated['set_number'] ?? $workoutLog->set_number,
            'reps' => $workoutLog->exercise->isTimed() ? null : ($validated['reps'] ?? $workoutLog->reps),
            'duration_seconds' => $workoutLog->exercise->isTimed() ? ($validated['duration_seconds'] ?? $workoutLog->duration_seconds) : null,
            'weight_kg' => (float) $validated['weight_kg'],
            'notes' => $validated['notes'] ?? $workoutLog->notes,
        ]);

        $pbService->recomputeSidePbs($request->user()->id, $workoutLog->exercise, $oldSide);
        if ($newSide !== $oldSide) {
            $pbService->recomputeSidePbs($request->user()->id, $workoutLog->exercise, $newSide);
        }

        return back()->with('status', 'Set updated.');
    }

    public function destroy(Request $request, WorkoutLog $workoutLog, PersonalBestService $pbService): RedirectResponse
    {
        abort_unless($workoutLog->user_id === $request->user()->id, 403);
        $exercise = $workoutLog->exercise;
        $side = $workoutLog->side;

        $workoutLog->delete();

        if ($exercise) {
            $pbService->recomputeSidePbs($request->user()->id, $exercise, $side);
        }

        return back()->with('status', 'Set deleted.');
    }
}
