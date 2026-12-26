<?php

namespace App\Services;

use App\Models\Exercise;
use App\Models\Program;
use App\Models\ProgramItem;
use App\Models\User;
use App\Models\WorkoutLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DataTransferService
{
    public function __construct(private readonly PersonalBestService $pbService)
    {
    }

    /**
     * Export the user's complete Momentum dataset as a versioned array.
     *
     * @return array<string, mixed>
     */
    public function exportJson(User $user): array
    {
        $exercises = Exercise::query()
            ->where('user_id', $user->id)
            ->orderBy('id')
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
            ])
            ->all();

        $programs = Program::query()
            ->where('user_id', $user->id)
            ->with(['items.exercise'])
            ->orderBy('id')
            ->get()
            ->map(fn (Program $prog) => [
                'id' => $prog->id,
                'name' => $prog->name,
                'description' => $prog->description,
                'is_active' => $prog->is_active,
                'items' => $prog->items->map(fn (ProgramItem $item) => [
                    'exercise_name' => $item->exercise?->name,
                    'schedule_mode' => $item->schedule_mode ?? ProgramItem::SCHEDULE_FIXED,
                    'days_of_week' => $item->days_of_week,
                    'weekly_target_sessions' => $item->weekly_target_sessions,
                    'sort_order' => $item->sort_order,
                    'target_sets' => $item->target_sets,
                    'target_reps' => $item->target_reps,
                    'target_duration_seconds' => $item->target_duration_seconds,
                    'target_weight_kg' => $item->target_weight_kg,
                ])->all(),
            ])
            ->all();

        $logs = WorkoutLog::query()
            ->where('user_id', $user->id)
            ->with(['exercise', 'programItem.program'])
            ->orderBy('logged_for_date')
            ->orderBy('logged_at')
            ->orderBy('id')
            ->get()
            ->map(fn (WorkoutLog $log) => [
                'exercise_name' => $log->exercise?->name,
                'exercise_type' => $log->exercise?->type,
                'exercise_laterality' => $log->exercise?->laterality,
                'program_name' => $log->programItem?->program?->name,
                'logged_for_date' => $log->logged_for_date->format('Y-m-d'),
                'logged_at' => $log->logged_at->toIso8601String(),
                'side' => $log->side,
                'set_number' => $log->set_number,
                'reps' => $log->reps,
                'duration_seconds' => $log->duration_seconds,
                'weight_kg' => $log->weight_kg,
                'is_pb' => $log->is_pb,
                'notes' => $log->notes,
            ])
            ->all();

        return [
            'app' => 'Momentum',
            'version' => 1,
            'exported_at' => now()->toIso8601String(),
            'exercises' => $exercises,
            'programs' => $programs,
            'workout_logs' => $logs,
        ];
    }

    /**
     * Export only the user's Exercise Library as a versioned JSON array.
     *
     * @return array<string, mixed>
     */
    public function exportExercisesJson(User $user): array
    {
        $exercises = Exercise::query()
            ->where('user_id', $user->id)
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->map(fn (Exercise $ex) => [
                'name' => $ex->name,
                'type' => $ex->type,
                'laterality' => $ex->laterality,
                'default_weight_kg' => $ex->default_weight_kg,
                'target_duration_seconds' => $ex->target_duration_seconds,
                'notes' => $ex->notes,
                'is_archived' => $ex->is_archived,
            ])
            ->values()
            ->all();

        return [
            'app' => 'Momentum',
            'kind' => 'exercise_library',
            'version' => 1,
            'exported_at' => now()->toIso8601String(),
            'exercises' => $exercises,
        ];
    }

    /**
     * Import exercises from a JSON library payload, skipping existing exercises on name collision.
     *
     * @param  array<string, mixed>  $payload
     * @return array{exercises_created: int, exercises_skipped: int}
     */
    public function importExercisesJson(User $user, array $payload, bool $dryRun = false): array
    {
        $rawList = isset($payload['exercises']) && is_array($payload['exercises'])
            ? $payload['exercises']
            : (array_is_list($payload) ? $payload : []);

        $stats = [
            'exercises_created' => 0,
            'exercises_skipped' => 0,
        ];

        $run = function () use ($user, $rawList, $dryRun, &$stats) {
            $exerciseMap = Exercise::query()
                ->where('user_id', $user->id)
                ->get()
                ->keyBy(fn (Exercise $e) => mb_strtolower(trim($e->name)));

            foreach ($rawList as $rawEx) {
                if (! is_array($rawEx)) {
                    continue;
                }
                $name = trim((string) ($rawEx['name'] ?? ''));
                if ($name === '') {
                    continue;
                }
                $key = mb_strtolower($name);
                if ($exerciseMap->has($key)) {
                    $stats['exercises_skipped']++;
                    continue;
                }

                $stats['exercises_created']++;
                if (! $dryRun) {
                    $type = in_array($rawEx['type'] ?? '', [Exercise::TYPE_REPS, Exercise::TYPE_TIMED_HOLD, Exercise::TYPE_STRETCH], true)
                        ? $rawEx['type']
                        : Exercise::TYPE_REPS;
                    $isTimed = in_array($type, [Exercise::TYPE_TIMED_HOLD, Exercise::TYPE_STRETCH], true);
                    $targetDuration = isset($rawEx['target_duration_seconds']) && (int) $rawEx['target_duration_seconds'] > 0
                        ? (int) $rawEx['target_duration_seconds']
                        : null;

                    $created = Exercise::create([
                        'user_id' => $user->id,
                        'name' => mb_substr($name, 0, 120),
                        'type' => $type,
                        'laterality' => ($rawEx['laterality'] ?? '') === Exercise::LATERALITY_UNILATERAL
                            ? Exercise::LATERALITY_UNILATERAL
                            : Exercise::LATERALITY_BILATERAL,
                        'default_weight_kg' => max(0.0, (float) ($rawEx['default_weight_kg'] ?? 0)),
                        'target_duration_seconds' => $isTimed ? $targetDuration : null,
                        'notes' => isset($rawEx['notes']) && $rawEx['notes'] !== '' ? (string) $rawEx['notes'] : null,
                        'is_archived' => (bool) ($rawEx['is_archived'] ?? false),
                    ]);
                    $exerciseMap->put($key, $created);
                } else {
                    $exerciseMap->put($key, new Exercise(['name' => $name]));
                }
            }
        };

        if ($dryRun) {
            $run();
        } else {
            DB::transaction($run);
        }

        return $stats;
    }

    public function exportCsv(User $user): string
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, [
            'date',
            'logged_at',
            'exercise',
            'type',
            'laterality',
            'side',
            'set_number',
            'reps',
            'duration_seconds',
            'weight_kg',
            'is_pb',
            'program',
            'notes',
        ]);

        $logs = WorkoutLog::query()
            ->where('user_id', $user->id)
            ->with(['exercise', 'programItem.program'])
            ->orderBy('logged_for_date')
            ->orderBy('logged_at')
            ->orderBy('id')
            ->get();

        foreach ($logs as $log) {
            fputcsv($handle, [
                $log->logged_for_date->format('Y-m-d'),
                $log->logged_at->toIso8601String(),
                $log->exercise?->name ?? '',
                $log->exercise?->type ?? '',
                $log->exercise?->laterality ?? '',
                $log->side,
                $log->set_number,
                $log->reps ?? '',
                $log->duration_seconds ?? '',
                $log->weight_kg,
                $log->is_pb ? '1' : '0',
                $log->programItem?->program?->name ?? '',
                $log->notes ?? '',
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle) ?: '';
        fclose($handle);

        return $csv;
    }

    /**
     * Import parsed JSON payload into the user's account inside a transaction.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, int>
     */
    public function importJson(User $user, array $payload, bool $dryRun = false): array
    {
        $stats = [
            'exercises_created' => 0,
            'exercises_matched' => 0,
            'programs_created' => 0,
            'logs_imported' => 0,
            'logs_skipped' => 0,
        ];

        $run = function () use ($user, $payload, $dryRun, &$stats) {
            $exerciseMap = Exercise::query()
                ->where('user_id', $user->id)
                ->get()
                ->keyBy(fn (Exercise $e) => mb_strtolower(trim($e->name)));

            foreach ($payload['exercises'] ?? [] as $rawEx) {
                $name = trim((string) ($rawEx['name'] ?? ''));
                if ($name === '') {
                    continue;
                }
                $key = mb_strtolower($name);
                if ($exerciseMap->has($key)) {
                    $stats['exercises_matched']++;
                    continue;
                }
                $stats['exercises_created']++;
                if (! $dryRun) {
                    $type = in_array($rawEx['type'] ?? '', ['reps', 'timed_hold', 'stretch'], true)
                        ? $rawEx['type']
                        : Exercise::TYPE_REPS;
                    $isTimed = in_array($type, [Exercise::TYPE_TIMED_HOLD, Exercise::TYPE_STRETCH], true);
                    $targetDuration = isset($rawEx['target_duration_seconds']) && (int) $rawEx['target_duration_seconds'] > 0
                        ? (int) $rawEx['target_duration_seconds']
                        : null;

                    $created = Exercise::create([
                        'user_id' => $user->id,
                        'name' => $name,
                        'type' => $type,
                        'laterality' => ($rawEx['laterality'] ?? '') === Exercise::LATERALITY_UNILATERAL
                            ? Exercise::LATERALITY_UNILATERAL
                            : Exercise::LATERALITY_BILATERAL,
                        'default_weight_kg' => (float) ($rawEx['default_weight_kg'] ?? 0),
                        'target_duration_seconds' => $isTimed ? $targetDuration : null,
                        'notes' => $rawEx['notes'] ?? null,
                        'is_archived' => (bool) ($rawEx['is_archived'] ?? false),
                    ]);
                    $exerciseMap->put($key, $created);
                } else {
                    $exerciseMap->put($key, new Exercise(['name' => $name]));
                }
            }

            foreach ($payload['programs'] ?? [] as $rawProg) {
                $progName = trim((string) ($rawProg['name'] ?? ''));
                if ($progName === '') {
                    continue;
                }
                $existingProg = Program::query()
                    ->where('user_id', $user->id)
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($progName)])
                    ->first();

                if ($existingProg) {
                    continue;
                }

                $stats['programs_created']++;
                if (! $dryRun) {
                    $program = Program::create([
                        'user_id' => $user->id,
                        'name' => $progName,
                        'description' => $rawProg['description'] ?? null,
                        'is_active' => (bool) ($rawProg['is_active'] ?? true),
                    ]);

                    foreach ($rawProg['items'] ?? [] as $idx => $rawItem) {
                        $exKey = mb_strtolower(trim((string) ($rawItem['exercise_name'] ?? '')));
                        $ex = $exerciseMap->get($exKey);
                        if (! $ex || ! $ex->exists) {
                            continue;
                        }
                        $scheduleMode = ($rawItem['schedule_mode'] ?? '') === ProgramItem::SCHEDULE_FLEXIBLE
                            ? ProgramItem::SCHEDULE_FLEXIBLE
                            : ProgramItem::SCHEDULE_FIXED;
                        ProgramItem::create([
                            'program_id' => $program->id,
                            'exercise_id' => $ex->id,
                            'schedule_mode' => $scheduleMode,
                            'days_of_week' => $scheduleMode === ProgramItem::SCHEDULE_FLEXIBLE
                                ? []
                                : array_values(array_map('intval', $rawItem['days_of_week'] ?? [1])),
                            'weekly_target_sessions' => $scheduleMode === ProgramItem::SCHEDULE_FLEXIBLE
                                ? max(1, min(7, (int) ($rawItem['weekly_target_sessions'] ?? 3)))
                                : null,
                            'sort_order' => (int) ($rawItem['sort_order'] ?? $idx),
                            'target_sets' => max(1, (int) ($rawItem['target_sets'] ?? 3)),
                            'target_reps' => isset($rawItem['target_reps']) ? (int) $rawItem['target_reps'] : null,
                            'target_duration_seconds' => isset($rawItem['target_duration_seconds']) ? (int) $rawItem['target_duration_seconds'] : null,
                            'target_weight_kg' => (float) ($rawItem['target_weight_kg'] ?? 0),
                        ]);
                    }
                }
            }

            foreach ($payload['workout_logs'] ?? [] as $rawLog) {
                $exName = trim((string) ($rawLog['exercise_name'] ?? ''));
                if ($exName === '') {
                    $stats['logs_skipped']++;
                    continue;
                }
                $exKey = mb_strtolower($exName);
                $ex = $exerciseMap->get($exKey);

                if (! $ex) {
                    $stats['exercises_created']++;
                    if (! $dryRun) {
                        $ex = Exercise::create([
                            'user_id' => $user->id,
                            'name' => $exName,
                            'type' => in_array($rawLog['exercise_type'] ?? '', ['reps', 'timed_hold', 'stretch'], true)
                                ? $rawLog['exercise_type']
                                : Exercise::TYPE_REPS,
                            'laterality' => ($rawLog['exercise_laterality'] ?? '') === Exercise::LATERALITY_UNILATERAL
                                ? Exercise::LATERALITY_UNILATERAL
                                : Exercise::LATERALITY_BILATERAL,
                            'default_weight_kg' => 0,
                        ]);
                    } else {
                        $ex = new Exercise(['name' => $exName]);
                    }
                    $exerciseMap->put($exKey, $ex);
                }

                $loggedDate = Carbon::parse((string) ($rawLog['logged_for_date'] ?? now()->toDateString()))->format('Y-m-d');
                $loggedAt = Carbon::parse((string) ($rawLog['logged_at'] ?? $loggedDate.' 12:00:00'));
                $side = in_array($rawLog['side'] ?? '', ['both', 'left', 'right'], true) ? $rawLog['side'] : 'both';
                $setNumber = max(1, (int) ($rawLog['set_number'] ?? 1));

                if ($ex->exists) {
                    $duplicate = WorkoutLog::query()
                        ->where('user_id', $user->id)
                        ->where('exercise_id', $ex->id)
                        ->whereDate('logged_for_date', $loggedDate)
                        ->where('logged_at', $loggedAt)
                        ->where('side', $side)
                        ->where('set_number', $setNumber)
                        ->exists();

                    if ($duplicate) {
                        $stats['logs_skipped']++;
                        continue;
                    }
                }

                if (! $dryRun && $ex->exists) {
                    WorkoutLog::create([
                        'user_id' => $user->id,
                        'exercise_id' => $ex->id,
                        'program_item_id' => null,
                        'logged_for_date' => $loggedDate,
                        'logged_at' => $loggedAt,
                        'side' => $side,
                        'set_number' => $setNumber,
                        'reps' => isset($rawLog['reps']) && $rawLog['reps'] !== '' ? (int) $rawLog['reps'] : null,
                        'duration_seconds' => isset($rawLog['duration_seconds']) && $rawLog['duration_seconds'] !== '' ? (int) $rawLog['duration_seconds'] : null,
                        'weight_kg' => (float) ($rawLog['weight_kg'] ?? 0),
                        'is_pb' => false,
                        'notes' => $rawLog['notes'] ?? null,
                    ]);
                }

                $stats['logs_imported']++;
            }

            if (! $dryRun) {
                $this->pbService->recomputeUserPbs($user);
            }
        };

        if ($dryRun) {
            $run();
        } else {
            DB::transaction($run);
        }

        return $stats;
    }

    /**
     * Parse CSV contents into the standard JSON import shape.
     *
     * @return array<string, mixed>
     */
    public function parseCsvToPayload(string $csvContent): array
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $csvContent);
        rewind($handle);

        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);

            return ['exercises' => [], 'programs' => [], 'workout_logs' => []];
        }

        $columns = array_map(fn ($col) => mb_strtolower(trim((string) $col)), $header);
        $logs = [];

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) !== count($columns)) {
                continue;
            }
            $assoc = array_combine($columns, $row);
            $logs[] = [
                'logged_for_date' => ($assoc['date'] ?? '') ?: now()->toDateString(),
                'logged_at' => ($assoc['logged_at'] ?? '') ?: ((($assoc['date'] ?? '') ?: now()->toDateString()).' 12:00:00'),
                'exercise_name' => $assoc['exercise'] ?? '',
                'exercise_type' => ($assoc['type'] ?? '') ?: 'reps',
                'exercise_laterality' => ($assoc['laterality'] ?? '') ?: 'bilateral',
                'side' => ($assoc['side'] ?? '') ?: 'both',
                'set_number' => (int) (($assoc['set_number'] ?? '') ?: 1),
                'reps' => isset($assoc['reps']) && $assoc['reps'] !== '' ? (int) $assoc['reps'] : null,
                'duration_seconds' => isset($assoc['duration_seconds']) && $assoc['duration_seconds'] !== '' ? (int) $assoc['duration_seconds'] : null,
                'weight_kg' => (float) (($assoc['weight_kg'] ?? '') ?: 0),
                'notes' => ($assoc['notes'] ?? '') ?: null,
            ];
        }

        fclose($handle);

        return [
            'exercises' => [],
            'programs' => [],
            'workout_logs' => $logs,
        ];
    }
}
