<?php

namespace App\Http\Controllers;

use App\Models\DeloadWeek;
use App\Models\Exercise;
use App\Models\Program;
use App\Models\ProgramItem;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProgramController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $programs = Program::query()
            ->where('user_id', $user->id)
            ->with(['items' => fn ($q) => $q->with('exercise')->orderBy('sort_order')->orderBy('id')])
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get()
            ->map(fn (Program $prog) => [
                'id' => $prog->id,
                'name' => $prog->name,
                'description' => $prog->description,
                'is_active' => $prog->is_active,
                'items' => $prog->items->map(fn (ProgramItem $item) => [
                    'id' => $item->id,
                    'exercise_id' => $item->exercise_id,
                    'exercise' => $item->exercise ? [
                        'id' => $item->exercise->id,
                        'name' => $item->exercise->name,
                        'type' => $item->exercise->type,
                        'laterality' => $item->exercise->laterality,
                        'default_weight_kg' => $item->exercise->default_weight_kg,
                        'target_duration_seconds' => $item->exercise->target_duration_seconds,
                    ] : null,
                    'days_of_week' => array_values(array_map('intval', $item->days_of_week ?? [])),
                    'schedule_mode' => $item->schedule_mode ?? ProgramItem::SCHEDULE_FIXED,
                    'weekly_target_sessions' => $item->weekly_target_sessions,
                    'sort_order' => $item->sort_order,
                    'target_sets' => $item->target_sets,
                    'target_reps' => $item->target_reps,
                    'target_duration_seconds' => $item->target_duration_seconds,
                    'target_weight_kg' => $item->target_weight_kg,
                ])->all(),
            ])
            ->all();

        $exercises = Exercise::query()
            ->where('user_id', $user->id)
            ->where('is_archived', false)
            ->orderBy('name')
            ->get(['id', 'name', 'type', 'laterality', 'default_weight_kg', 'target_duration_seconds']);

        $currentWeekStart = DeloadWeek::isoWeekStartFor(CarbonImmutable::today());
        $currentDeload = DeloadWeek::query()
            ->where('user_id', $user->id)
            ->whereDate('week_start_date', $currentWeekStart)
            ->first();

        return Inertia::render('Programs', [
            'programs' => $programs,
            'exercises' => $exercises,
            'deload' => [
                'is_deload_week' => $currentDeload !== null,
                'week_start_date' => $currentWeekStart,
                'week_end_date' => CarbonImmutable::parse($currentWeekStart)->addDays(6)->format('Y-m-d'),
                'notes' => $currentDeload?->notes,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        Program::create([
            'user_id' => $request->user()->id,
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return back()->with('status', 'Programme created.');
    }

    public function update(Request $request, Program $program): RedirectResponse
    {
        abort_unless($program->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['required', 'boolean'],
        ]);

        $program->update([
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active' => $validated['is_active'],
        ]);

        return back()->with('status', 'Programme updated.');
    }

    public function destroy(Request $request, Program $program): RedirectResponse
    {
        abort_unless($program->user_id === $request->user()->id, 403);

        $program->delete();

        return back()->with('status', 'Programme deleted.');
    }

    public function storeItem(Request $request, Program $program): RedirectResponse
    {
        abort_unless($program->user_id === $request->user()->id, 403);

        $validated = $this->validateItem($request, $request->user()->id);
        $nextOrder = ((int) $program->items()->max('sort_order')) + 1;

        $program->items()->create([
            ...$validated,
            'sort_order' => $validated['sort_order'] ?? $nextOrder,
        ]);

        return back()->with('status', 'Exercise added to programme.');
    }

    public function updateItem(Request $request, ProgramItem $programItem): RedirectResponse
    {
        $programItem->load('program');
        abort_unless($programItem->program->user_id === $request->user()->id, 403);

        $validated = $this->validateItem($request, $request->user()->id);
        $programItem->update([
            ...$validated,
            'sort_order' => $validated['sort_order'] ?? $programItem->sort_order,
        ]);

        return back()->with('status', 'Programme target updated.');
    }

    public function destroyItem(Request $request, ProgramItem $programItem): RedirectResponse
    {
        $programItem->load('program');
        abort_unless($programItem->program->user_id === $request->user()->id, 403);

        $programItem->delete();

        return back()->with('status', 'Exercise removed from programme.');
    }

    public function toggleDeload(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'week_start_date' => ['nullable', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $date = ! empty($validated['week_start_date'])
            ? CarbonImmutable::parse($validated['week_start_date'])
            : CarbonImmutable::today();
        $weekStart = DeloadWeek::isoWeekStartFor($date);

        $existing = DeloadWeek::query()
            ->where('user_id', $request->user()->id)
            ->whereDate('week_start_date', $weekStart)
            ->first();

        if ($existing) {
            $existing->delete();

            return back()->with('status', 'Deload week ended. Normal programme tracking resumed.');
        }

        DeloadWeek::create([
            'user_id' => $request->user()->id,
            'week_start_date' => $weekStart,
            'notes' => isset($validated['notes']) && trim((string) $validated['notes']) !== ''
                ? trim((string) $validated['notes'])
                : null,
        ]);

        return back()->with('status', 'Deload week activated — streaks and adherence are protected this week.');
    }

    public function applyProgression(Request $request, ProgramItem $programItem): RedirectResponse
    {
        $programItem->load(['program', 'exercise']);
        abort_unless($programItem->program->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'target_reps' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'target_duration_seconds' => ['nullable', 'integer', 'min:1', 'max:7200'],
            'target_weight_kg' => ['nullable', 'numeric', 'min:0', 'max:1000'],
        ]);

        $exercise = $programItem->exercise;
        if (! $exercise) {
            return back();
        }

        if ($exercise->isTimed()) {
            $nextDuration = $validated['target_duration_seconds'] ?? (($programItem->target_duration_seconds ?? 30) + 5);
            $programItem->update([
                'target_duration_seconds' => (int) $nextDuration,
            ]);
        } else {
            $updates = [];
            if (array_key_exists('target_reps', $validated) && $validated['target_reps'] !== null) {
                $updates['target_reps'] = (int) $validated['target_reps'];
            }
            if (array_key_exists('target_weight_kg', $validated) && $validated['target_weight_kg'] !== null) {
                $updates['target_weight_kg'] = (float) $validated['target_weight_kg'];
            }
            if ($updates === []) {
                if ((float) $programItem->target_weight_kg > 0) {
                    $updates['target_weight_kg'] = round((float) $programItem->target_weight_kg + 2.5, 2);
                } else {
                    $updates['target_reps'] = (int) ($programItem->target_reps ?? 10) + 2;
                }
            }
            $programItem->update($updates);
        }

        return back()->with('status', "Progression applied to {$exercise->name}.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateItem(Request $request, int $userId): array
    {
        $scheduleMode = $request->string('schedule_mode')->toString() ?: ProgramItem::SCHEDULE_FIXED;
        if (! in_array($scheduleMode, [ProgramItem::SCHEDULE_FIXED, ProgramItem::SCHEDULE_FLEXIBLE], true)) {
            $scheduleMode = ProgramItem::SCHEDULE_FIXED;
        }

        $validated = $request->validate([
            'exercise_id' => [
                'required',
                Rule::exists('exercises', 'id')->where(fn ($q) => $q->where('user_id', $userId)),
            ],
            'schedule_mode' => ['sometimes', Rule::in([ProgramItem::SCHEDULE_FIXED, ProgramItem::SCHEDULE_FLEXIBLE])],
            'days_of_week' => $scheduleMode === ProgramItem::SCHEDULE_FIXED
                ? ['required', 'array', 'min:1']
                : ['nullable', 'array'],
            'days_of_week.*' => ['integer', 'min:1', 'max:7'],
            'weekly_target_sessions' => $scheduleMode === ProgramItem::SCHEDULE_FLEXIBLE
                ? ['required', 'integer', 'min:1', 'max:7']
                : ['nullable', 'integer', 'min:1', 'max:7'],
            'target_sets' => ['required', 'integer', 'min:1', 'max:50'],
            'target_reps' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'target_duration_seconds' => ['nullable', 'integer', 'min:1', 'max:7200'],
            'target_weight_kg' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $exercise = Exercise::findOrFail($validated['exercise_id']);
        if ($exercise->isTimed() && empty($validated['target_duration_seconds'])) {
            $validated['target_duration_seconds'] = $exercise->target_duration_seconds ?? 30;
        }
        if (! $exercise->isTimed() && empty($validated['target_reps'])) {
            $validated['target_reps'] = 10;
        }

        $days = $scheduleMode === ProgramItem::SCHEDULE_FIXED
            ? array_values(array_unique(array_map('intval', $validated['days_of_week'] ?? [1])))
            : [];

        return [
            'exercise_id' => $exercise->id,
            'schedule_mode' => $scheduleMode,
            'days_of_week' => $days,
            'weekly_target_sessions' => $scheduleMode === ProgramItem::SCHEDULE_FLEXIBLE
                ? (int) ($validated['weekly_target_sessions'] ?? 3)
                : null,
            'target_sets' => (int) $validated['target_sets'],
            'target_reps' => $exercise->isTimed() ? null : (int) $validated['target_reps'],
            'target_duration_seconds' => $exercise->isTimed() ? (int) $validated['target_duration_seconds'] : null,
            'target_weight_kg' => (float) ($validated['target_weight_kg'] ?? 0),
            'sort_order' => $validated['sort_order'] ?? null,
        ];
    }
}
