<?php

namespace App\Services;

use App\Models\Exercise;
use App\Models\User;
use App\Models\WorkoutLog;
use Illuminate\Support\Collection;

class PersonalBestService
{
    public static function epleyE1rm(float $weightKg, int $reps): float
    {
        if ($weightKg <= 0 || $reps <= 0) {
            return 0.0;
        }

        if ($reps === 1) {
            return round($weightKg, 2);
        }

        return round($weightKg * (1 + ($reps / 30)), 2);
    }

    public static function weightKey(float $weightKg): string
    {
        $formatted = rtrim(rtrim(number_format(max(0.0, $weightKg), 2, '.', ''), '0'), '.');

        return $formatted === '' ? '0' : $formatted;
    }

    /**
     * Summarize PBs per side ('both' for bilateral; 'left' and 'right' for unilateral).
     *
     * @return array<string, mixed>
     */
    public function getExercisePbs(User $user, Exercise $exercise): array
    {
        $sides = $exercise->isUnilateral()
            ? [WorkoutLog::SIDE_LEFT, WorkoutLog::SIDE_RIGHT]
            : [WorkoutLog::SIDE_BOTH];

        $logsBySide = WorkoutLog::query()
            ->where('user_id', $user->id)
            ->where('exercise_id', $exercise->id)
            ->whereIn('side', $sides)
            ->orderBy('logged_for_date')
            ->orderBy('logged_at')
            ->orderBy('id')
            ->get()
            ->groupBy('side');

        $result = [];

        foreach ($sides as $side) {
            $result[$side] = $this->summarizeSideLogs($exercise, $logsBySide->get($side, collect()));
        }

        return $result;
    }

    /**
     * Get the active PB in seconds for Timed Hold / Stretch at the given side and weight.
     */
    public function getTimerPbForWeight(User $user, Exercise $exercise, string $side, float $weightKg): array
    {
        $pbs = $this->getExercisePbs($user, $exercise);
        $sideSummary = $pbs[$side] ?? null;
        $key = self::weightKey($weightKg);

        $weightPb = $sideSummary['per_weight_pbs'][$key]['value'] ?? 0;
        $overallPb = $sideSummary['overall_duration_pb']['duration_seconds'] ?? 0;

        return [
            'pb_seconds' => (int) $weightPb,
            'overall_pb_seconds' => (int) $overallPb,
            'weight_key' => $key,
        ];
    }

    /**
     * Check whether a prospective new log achieves a new PB against existing history.
     *
     * @return array{is_pb: bool, is_overall_pb: bool, is_weight_pb: bool, reason: ?string}
     */
    public function evaluateCandidateLog(
        User $user,
        Exercise $exercise,
        string $side,
        ?int $reps,
        ?int $durationSeconds,
        float $weightKg,
    ): array {
        $existingLogs = WorkoutLog::query()
            ->where('user_id', $user->id)
            ->where('exercise_id', $exercise->id)
            ->where('side', $side)
            ->get();

        $weightKey = self::weightKey($weightKg);

        if ($exercise->isTimed()) {
            $dur = (int) ($durationSeconds ?? 0);
            if ($dur <= 0) {
                return ['is_pb' => false, 'is_overall_pb' => false, 'is_weight_pb' => false, 'reason' => null];
            }

            $bestAtWeight = $existingLogs
                ->filter(fn (WorkoutLog $log) => self::weightKey((float) $log->weight_kg) === $weightKey)
                ->max('duration_seconds') ?? 0;

            $bestOverall = $existingLogs->max('duration_seconds') ?? 0;

            $isWeightPb = $dur > (int) $bestAtWeight;
            $isOverallPb = $dur > (int) $bestOverall;

            return [
                'is_pb' => $isWeightPb || $isOverallPb,
                'is_overall_pb' => $isOverallPb,
                'is_weight_pb' => $isWeightPb,
                'reason' => $isOverallPb ? 'All-time duration PB' : ($isWeightPb ? "{$weightKey}kg duration PB" : null),
            ];
        }

        $actualReps = (int) ($reps ?? 0);
        if ($actualReps <= 0) {
            return ['is_pb' => false, 'is_overall_pb' => false, 'is_weight_pb' => false, 'reason' => null];
        }

        if ($weightKg <= 0.0) {
            $bestBw = $existingLogs
                ->filter(fn (WorkoutLog $log) => (float) $log->weight_kg <= 0.0)
                ->max('reps') ?? 0;

            $isPb = $actualReps > (int) $bestBw;

            return [
                'is_pb' => $isPb,
                'is_overall_pb' => $isPb,
                'is_weight_pb' => $isPb,
                'reason' => $isPb ? 'Bodyweight reps PB' : null,
            ];
        }

        $candidateE1rm = self::epleyE1rm($weightKg, $actualReps);
        $bestE1rm = $existingLogs
            ->filter(fn (WorkoutLog $log) => (float) $log->weight_kg > 0.0 && (int) $log->reps > 0)
            ->map(fn (WorkoutLog $log) => self::epleyE1rm((float) $log->weight_kg, (int) $log->reps))
            ->max() ?? 0.0;

        $bestAtWeight = $existingLogs
            ->filter(fn (WorkoutLog $log) => self::weightKey((float) $log->weight_kg) === $weightKey)
            ->max('reps') ?? 0;

        $isOverallPb = $candidateE1rm > (float) $bestE1rm;
        $isWeightPb = $actualReps > (int) $bestAtWeight;

        return [
            'is_pb' => $isOverallPb || $isWeightPb,
            'is_overall_pb' => $isOverallPb,
            'is_weight_pb' => $isWeightPb,
            'reason' => $isOverallPb ? "Epley e1RM PB ({$candidateE1rm}kg)" : ($isWeightPb ? "{$weightKey}kg reps PB" : null),
        ];
    }

    /**
     * Chronologically recompute is_pb flags for one exercise + side after edits, deletes, or imports.
     */
    public function recomputeSidePbs(int $userId, Exercise $exercise, string $side): void
    {
        $logs = WorkoutLog::query()
            ->where('user_id', $userId)
            ->where('exercise_id', $exercise->id)
            ->where('side', $side)
            ->orderBy('logged_for_date')
            ->orderBy('logged_at')
            ->orderBy('id')
            ->get();

        $bestBwReps = 0;
        $bestE1rm = 0.0;
        $bestOverallDuration = 0;
        $bestPerWeight = [];

        foreach ($logs as $log) {
            $weightKey = self::weightKey((float) $log->weight_kg);
            $isPb = false;

            if ($exercise->isTimed()) {
                $dur = (int) ($log->duration_seconds ?? 0);
                if ($dur > 0) {
                    $prevAtWeight = $bestPerWeight[$weightKey] ?? 0;
                    if ($dur > $prevAtWeight) {
                        $bestPerWeight[$weightKey] = $dur;
                        $isPb = true;
                    }
                    if ($dur > $bestOverallDuration) {
                        $bestOverallDuration = $dur;
                        $isPb = true;
                    }
                }
            } else {
                $reps = (int) ($log->reps ?? 0);
                $weight = (float) $log->weight_kg;
                if ($reps > 0) {
                    if ($weight <= 0.0) {
                        if ($reps > $bestBwReps) {
                            $bestBwReps = $reps;
                            $isPb = true;
                        }
                    } else {
                        $e1rm = self::epleyE1rm($weight, $reps);
                        if ($e1rm > $bestE1rm) {
                            $bestE1rm = $e1rm;
                            $isPb = true;
                        }
                        $prevAtWeight = $bestPerWeight[$weightKey] ?? 0;
                        if ($reps > $prevAtWeight) {
                            $bestPerWeight[$weightKey] = $reps;
                            $isPb = true;
                        }
                    }
                }
            }

            if ((bool) $log->is_pb !== $isPb) {
                $log->forceFill(['is_pb' => $isPb])->saveQuietly();
            }
        }
    }

    public function recomputeUserPbs(User $user): void
    {
        $exercises = Exercise::query()->where('user_id', $user->id)->get();
        foreach ($exercises as $exercise) {
            $sides = $exercise->isUnilateral()
                ? [WorkoutLog::SIDE_LEFT, WorkoutLog::SIDE_RIGHT]
                : [WorkoutLog::SIDE_BOTH];

            foreach ($sides as $side) {
                $this->recomputeSidePbs($user->id, $exercise, $side);
            }
        }
    }

    /**
     * @param  Collection<int, WorkoutLog>  $logs
     * @return array<string, mixed>
     */
    private function summarizeSideLogs(Exercise $exercise, Collection $logs): array
    {
        $perWeight = [];

        if ($exercise->isTimed()) {
            $bestBw = null;
            $bestOverall = null;

            foreach ($logs as $log) {
                $dur = (int) ($log->duration_seconds ?? 0);
                if ($dur <= 0) {
                    continue;
                }
                $weight = (float) $log->weight_kg;
                $key = self::weightKey($weight);
                $date = $log->logged_for_date?->format('Y-m-d');

                if (! isset($perWeight[$key]) || $dur > $perWeight[$key]['value']) {
                    $perWeight[$key] = [
                        'weight_kg' => $weight,
                        'value' => $dur,
                        'date' => $date,
                    ];
                }

                if ($weight <= 0.0 && ($bestBw === null || $dur > $bestBw['duration_seconds'])) {
                    $bestBw = ['duration_seconds' => $dur, 'date' => $date];
                }

                if ($bestOverall === null || $dur > $bestOverall['duration_seconds']) {
                    $bestOverall = [
                        'duration_seconds' => $dur,
                        'weight_kg' => $weight,
                        'date' => $date,
                    ];
                }
            }

            ksort($perWeight, SORT_NUMERIC);

            return [
                'kind' => 'duration',
                'bodyweight_pb' => $bestBw,
                'overall_duration_pb' => $bestOverall,
                'per_weight_pbs' => $perWeight,
                'headline_label' => $bestOverall
                    ? sprintf(
                        '%s%s',
                        self::formatDuration($bestOverall['duration_seconds']),
                        $bestOverall['weight_kg'] > 0 ? ' @ '.self::weightKey($bestOverall['weight_kg']).'kg' : ' · BW'
                    )
                    : null,
                'headline_date' => $bestOverall['date'] ?? null,
            ];
        }

        $bestBw = null;
        $bestE1rm = null;

        foreach ($logs as $log) {
            $reps = (int) ($log->reps ?? 0);
            if ($reps <= 0) {
                continue;
            }
            $weight = (float) $log->weight_kg;
            $key = self::weightKey($weight);
            $date = $log->logged_for_date?->format('Y-m-d');

            if (! isset($perWeight[$key]) || $reps > $perWeight[$key]['value']) {
                $perWeight[$key] = [
                    'weight_kg' => $weight,
                    'value' => $reps,
                    'date' => $date,
                ];
            }

            if ($weight <= 0.0) {
                if ($bestBw === null || $reps > $bestBw['reps']) {
                    $bestBw = ['reps' => $reps, 'date' => $date];
                }
            } else {
                $e1rm = self::epleyE1rm($weight, $reps);
                if ($bestE1rm === null || $e1rm > $bestE1rm['e1rm']) {
                    $bestE1rm = [
                        'e1rm' => $e1rm,
                        'reps' => $reps,
                        'weight_kg' => $weight,
                        'date' => $date,
                    ];
                }
            }
        }

        ksort($perWeight, SORT_NUMERIC);

        $headline = null;
        $headlineDate = null;
        if ($bestE1rm !== null) {
            $headline = "{$bestE1rm['reps']} × ".self::weightKey($bestE1rm['weight_kg'])."kg ({$bestE1rm['e1rm']}kg e1RM)";
            $headlineDate = $bestE1rm['date'] ?? null;
        } elseif ($bestBw !== null) {
            $headline = "{$bestBw['reps']} reps · BW";
            $headlineDate = $bestBw['date'] ?? null;
        }

        return [
            'kind' => 'reps',
            'bodyweight_pb' => $bestBw,
            'weighted_e1rm_pb' => $bestE1rm,
            'per_weight_pbs' => $perWeight,
            'headline_label' => $headline,
            'headline_date' => $headlineDate,
        ];
    }

    public static function formatDuration(int $seconds): string
    {
        $mins = intdiv($seconds, 60);
        $secs = $seconds % 60;

        return sprintf('%d:%02d', $mins, $secs);
    }
}
