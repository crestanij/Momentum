<?php

namespace App\Http\Controllers;

use App\Models\Exercise;
use App\Services\PersonalBestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ExerciseController extends Controller
{
    public function index(Request $request, PersonalBestService $pbService): Response
    {
        $user = $request->user();

        $exercises = Exercise::query()
            ->where('user_id', $user->id)
            ->withCount('workoutLogs')
            ->orderBy('is_archived')
            ->orderBy('name')
            ->get()
            ->map(fn (Exercise $ex) => [
                'id' => $ex->id,
                'name' => $ex->name,
                'type' => $ex->type,
                'laterality' => $ex->laterality,
                'default_weight_kg' => $ex->default_weight_kg,
                'notes' => $ex->notes,
                'is_archived' => $ex->is_archived,
                'logs_count' => $ex->workout_logs_count,
                'pbs' => $pbService->getExercisePbs($user, $ex),
            ])
            ->all();

        return Inertia::render('Exercises', [
            'exercises' => $exercises,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in([Exercise::TYPE_REPS, Exercise::TYPE_TIMED_HOLD, Exercise::TYPE_STRETCH])],
            'laterality' => ['required', Rule::in([Exercise::LATERALITY_BILATERAL, Exercise::LATERALITY_UNILATERAL])],
            'default_weight_kg' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        Exercise::create([
            'user_id' => $request->user()->id,
            'name' => trim($validated['name']),
            'type' => $validated['type'],
            'laterality' => $validated['laterality'],
            'default_weight_kg' => (float) ($validated['default_weight_kg'] ?? 0),
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('status', 'Exercise created.');
    }

    public function update(Request $request, Exercise $exercise): RedirectResponse
    {
        abort_unless($exercise->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in([Exercise::TYPE_REPS, Exercise::TYPE_TIMED_HOLD, Exercise::TYPE_STRETCH])],
            'laterality' => ['required', Rule::in([Exercise::LATERALITY_BILATERAL, Exercise::LATERALITY_UNILATERAL])],
            'default_weight_kg' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'is_archived' => ['sometimes', 'boolean'],
        ]);

        $exercise->update([
            'name' => trim($validated['name']),
            'type' => $validated['type'],
            'laterality' => $validated['laterality'],
            'default_weight_kg' => (float) ($validated['default_weight_kg'] ?? 0),
            'notes' => $validated['notes'] ?? null,
            'is_archived' => $validated['is_archived'] ?? $exercise->is_archived,
        ]);

        return back()->with('status', 'Exercise updated.');
    }

    public function destroy(Request $request, Exercise $exercise): RedirectResponse
    {
        abort_unless($exercise->user_id === $request->user()->id, 403);

        $exercise->delete();

        return back()->with('status', 'Exercise deleted.');
    }
}
