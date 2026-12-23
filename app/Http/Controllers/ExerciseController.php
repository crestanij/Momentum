<?php

namespace App\Http\Controllers;

use App\Models\Exercise;
use App\Services\DataTransferService;
use App\Services\PersonalBestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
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
                'target_duration_seconds' => $ex->target_duration_seconds,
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
            'target_duration_seconds' => ['nullable', 'integer', 'min:1', 'max:7200'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $isTimed = in_array($validated['type'], [Exercise::TYPE_TIMED_HOLD, Exercise::TYPE_STRETCH], true);

        Exercise::create([
            'user_id' => $request->user()->id,
            'name' => trim($validated['name']),
            'type' => $validated['type'],
            'laterality' => $validated['laterality'],
            'default_weight_kg' => (float) ($validated['default_weight_kg'] ?? 0),
            'target_duration_seconds' => $isTimed && isset($validated['target_duration_seconds'])
                ? (int) $validated['target_duration_seconds']
                : null,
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
            'target_duration_seconds' => ['nullable', 'integer', 'min:1', 'max:7200'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'is_archived' => ['sometimes', 'boolean'],
        ]);

        $isTimed = in_array($validated['type'], [Exercise::TYPE_TIMED_HOLD, Exercise::TYPE_STRETCH], true);

        $exercise->update([
            'name' => trim($validated['name']),
            'type' => $validated['type'],
            'laterality' => $validated['laterality'],
            'default_weight_kg' => (float) ($validated['default_weight_kg'] ?? 0),
            'target_duration_seconds' => $isTimed && isset($validated['target_duration_seconds'])
                ? (int) $validated['target_duration_seconds']
                : null,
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

    public function export(Request $request, DataTransferService $transfer): HttpResponse
    {
        $payload = $transfer->exportExercisesJson($request->user());
        $filename = 'momentum-exercises-'.now()->format('Y-m-d').'.json';

        return response(
            json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            200,
            [
                'Content-Type' => 'application/json',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ],
        );
    }

    public function previewImport(Request $request, DataTransferService $transfer): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:5120'],
        ]);

        $payload = $this->parseExerciseJsonFile($request);
        if ($payload === null) {
            return response()->json([
                'message' => 'Could not parse JSON file. Expected a Momentum exercise library export.',
            ], 422);
        }

        $summary = $transfer->importExercisesJson($request->user(), $payload, dryRun: true);

        return response()->json([
            'summary' => $summary,
        ]);
    }

    public function import(Request $request, DataTransferService $transfer): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:5120'],
        ]);

        $payload = $this->parseExerciseJsonFile($request);
        if ($payload === null) {
            return back()->withErrors(['file' => 'Invalid JSON exercise library file.']);
        }

        $stats = $transfer->importExercisesJson($request->user(), $payload, dryRun: false);

        return back()->with(
            'status',
            "Library import complete: {$stats['exercises_created']} added, {$stats['exercises_skipped']} skipped (already exist).",
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    private function parseExerciseJsonFile(Request $request): ?array
    {
        $file = $request->file('file');
        if (! $file) {
            return null;
        }

        $content = file_get_contents($file->getRealPath()) ?: '';
        $decoded = json_decode($content, true);

        if (! is_array($decoded)) {
            return null;
        }

        if (isset($decoded['exercises']) && is_array($decoded['exercises'])) {
            return $decoded;
        }

        if (array_is_list($decoded)) {
            return ['exercises' => $decoded];
        }

        return null;
    }
}
