<?php

namespace App\Services;

use App\Models\Exercise;
use App\Models\ProgramItem;
use App\Models\User;
use App\Models\WorkoutLog;
use Carbon\CarbonImmutable;

class InsightsService
{
    public function __construct(private readonly PersonalBestService $pbService)
    {
    }

    /**
     * Generate actionable strength & mobility insights from the user's training history.
     *
     * @return array<string, mixed>
     */
    public function buildInsights(User $user): array
    {
        $today = CarbonImmutable::today();
        $thirtyDaysAgo = $today->subDays(30);
        $fourteenDaysAgo = $today->subDays(14);

        $exercises = Exercise::query()
            ->where('user_id', $user->id)
            ->where('is_archived', false)
            ->orderBy('name')
            ->get()
            ->keyBy('id');

        $logs = WorkoutLog::query()
            ->where('user_id', $user->id)
            ->orderBy('logged_for_date')
            ->orderBy('logged_at')
            ->get();

        $activeItems = ProgramItem::query()
            ->whereHas('program', fn ($q) => $q->where('user_id', $user->id)->where('is_active', true))
            ->with(['exercise', 'program'])
            ->get();

        $insights = [];

        // 1. Unilateral Left/Right Imbalance Alerts (last 30 days: Volume & Strength)
        foreach ($exercises as $exercise) {
            if (! $exercise->isUnilateral()) {
                continue;
            }

            $recent = $logs->filter(
                fn (WorkoutLog $log) => $log->exercise_id === $exercise->id && $log->logged_for_date->gte($thirtyDaysAgo)
            );

            $leftLogs = $recent->where('side', WorkoutLog::SIDE_LEFT);
            $rightLogs = $recent->where('side', WorkoutLog::SIDE_RIGHT);

            // 1a. Volume Imbalance
            $leftTotal = $leftLogs->sum(
                fn (WorkoutLog $log) => $exercise->isTimed() ? (int) $log->duration_seconds : (int) $log->reps
            );
            $rightTotal = $rightLogs->sum(
                fn (WorkoutLog $log) => $exercise->isTimed() ? (int) $log->duration_seconds : (int) $log->reps
            );

            $maxSide = max($leftTotal, $rightTotal);
            $minSide = min($leftTotal, $rightTotal);

            if ($maxSide > 0) {
                $gapPct = (int) round((($maxSide - $minSide) / $maxSide) * 100);
                if ($gapPct >= 10) {
                    $lagging = $leftTotal < $rightTotal ? 'Left' : 'Right';
                    $leading = $leftTotal < $rightTotal ? 'Right' : 'Left';
                    $unit = $exercise->isTimed() ? 's' : ' reps';
                    $insights[] = [
                        'id' => "imbalance-volume-{$exercise->id}",
                        'category' => 'imbalance_volume',
                        'severity' => $gapPct >= 20 ? 'warning' : 'info',
                        'title' => "{$exercise->name}: {$lagging} side trails in volume by {$gapPct}%",
                        'detail' => "Over the last 30 days, {$leading} logged {$maxSide}{$unit} vs {$lagging} {$minSide}{$unit}. Consider starting sets with your {$lagging} side.",
                        'exercise_id' => $exercise->id,
                    ];
                }
            }

            // 1b. Strength / Peak Performance Imbalance (requires both sides logged in last 30 days)
            if ($leftLogs->isNotEmpty() && $rightLogs->isNotEmpty()) {
                if ($exercise->isTimed()) {
                    $leftPeak = (float) ($leftLogs->max('duration_seconds') ?? 0);
                    $rightPeak = (float) ($rightLogs->max('duration_seconds') ?? 0);
                    $formatPeak = fn (float $v): string => PersonalBestService::formatDuration((int) round($v));
                    $metricDesc = 'longest hold';
                } else {
                    $hasWeighted = $recent->contains(fn (WorkoutLog $l) => (float) $l->weight_kg > 0 && (int) $l->reps > 0);
                    if ($hasWeighted) {
                        $leftPeak = (float) ($leftLogs
                            ->filter(fn (WorkoutLog $l) => (float) $l->weight_kg > 0 && (int) $l->reps > 0)
                            ->map(fn (WorkoutLog $l) => PersonalBestService::epleyE1rm((float) $l->weight_kg, (int) $l->reps))
                            ->max() ?? 0.0);
                        $rightPeak = (float) ($rightLogs
                            ->filter(fn (WorkoutLog $l) => (float) $l->weight_kg > 0 && (int) $l->reps > 0)
                            ->map(fn (WorkoutLog $l) => PersonalBestService::epleyE1rm((float) $l->weight_kg, (int) $l->reps))
                            ->max() ?? 0.0);
                        $formatPeak = fn (float $v): string => round($v, 1).'kg e1RM';
                        $metricDesc = 'peak estimated 1RM';
                    } else {
                        $leftPeak = (float) ($leftLogs->max('reps') ?? 0);
                        $rightPeak = (float) ($rightLogs->max('reps') ?? 0);
                        $formatPeak = fn (float $v): string => ((int) round($v)).' reps';
                        $metricDesc = 'best single set';
                    }
                }

                $maxPeak = max($leftPeak, $rightPeak);
                $minPeak = min($leftPeak, $rightPeak);

                if ($maxPeak > 0 && $minPeak > 0) {
                    $strengthGapPct = (int) round((($maxPeak - $minPeak) / $maxPeak) * 100);
                    if ($strengthGapPct >= 10) {
                        $lagging = $leftPeak < $rightPeak ? 'Left' : 'Right';
                        $leading = $leftPeak < $rightPeak ? 'Right' : 'Left';
                        $insights[] = [
                            'id' => "imbalance-strength-{$exercise->id}",
                            'category' => 'imbalance_strength',
                            'severity' => $strengthGapPct >= 20 ? 'warning' : 'info',
                            'title' => "{$exercise->name}: {$lagging} side is {$strengthGapPct}% weaker",
                            'detail' => "Over the last 30 days, {$leading} reached {$formatPeak($maxPeak)} vs {$lagging} {$formatPeak($minPeak)} ({$metricDesc}). Match working sets to your {$lagging} side to close the gap.",
                            'exercise_id' => $exercise->id,
                        ];
                    }
                }
            }
        }

        // 2. Monthly Comparison Pace Forecast
        $currentMonthKey = $today->format('Y-m');
        $lastMonthKey = $today->subMonthNoOverflow()->format('Y-m');
        $dayOfMonth = $today->day;

        foreach ($exercises as $exercise) {
            $exLogs = $logs->where('exercise_id', $exercise->id);
            if ($exLogs->isEmpty()) {
                continue;
            }

            $currentToDate = $exLogs
                ->filter(fn (WorkoutLog $log) => $log->logged_for_date->format('Y-m') === $currentMonthKey)
                ->sum(fn (WorkoutLog $log) => $exercise->isTimed() ? (int) $log->duration_seconds : (int) $log->reps);

            $lastMonthSameDay = $exLogs
                ->filter(fn (WorkoutLog $log) => $log->logged_for_date->format('Y-m') === $lastMonthKey && $log->logged_for_date->day <= $dayOfMonth)
                ->sum(fn (WorkoutLog $log) => $exercise->isTimed() ? (int) $log->duration_seconds : (int) $log->reps);

            if ($currentToDate > 0 && $lastMonthSameDay > 0) {
                $diff = $currentToDate - $lastMonthSameDay;
                $unit = $exercise->isTimed() ? 's' : ' reps';
                if ($diff > 0) {
                    $insights[] = [
                        'id' => "monthly-ahead-{$exercise->id}",
                        'category' => 'monthly_comparison',
                        'severity' => 'positive',
                        'title' => "{$exercise->name}: Ahead of last month (+{$diff}{$unit})",
                        'detail' => "At day {$dayOfMonth}, you're at {$currentToDate}{$unit} vs {$lastMonthSameDay}{$unit} at this point last month.",
                        'exercise_id' => $exercise->id,
                    ];
                } elseif ($diff < 0) {
                    $behind = abs($diff);
                    $insights[] = [
                        'id' => "monthly-behind-{$exercise->id}",
                        'category' => 'monthly_comparison',
                        'severity' => 'info',
                        'title' => "{$exercise->name}: {$behind}{$unit} behind last month",
                        'detail' => "You've logged {$currentToDate}{$unit} so far this month vs {$lastMonthSameDay}{$unit} by day {$dayOfMonth} last month.",
                        'exercise_id' => $exercise->id,
                    ];
                }
            }
        }

        // 3. PB Readiness Radar (recent 14d within 15% of current PB)
        foreach ($exercises as $exercise) {
            $recent14 = $logs->filter(
                fn (WorkoutLog $log) => $log->exercise_id === $exercise->id && $log->logged_for_date->gte($fourteenDaysAgo)
            );
            if ($recent14->isEmpty()) {
                continue;
            }

            $pbs = $this->pbService->getExercisePbs($user, $exercise);
            foreach ($pbs as $side => $summary) {
                if ($exercise->isTimed()) {
                    $pbSec = $summary['overall_duration_pb']['duration_seconds'] ?? 0;
                    if ($pbSec < 15) {
                        continue;
                    }
                    $recentBest = $recent14->where('side', $side)->max('duration_seconds') ?? 0;
                    if ($recentBest > 0 && $recentBest < $pbSec && $recentBest >= ($pbSec * 0.85)) {
                        $gap = $pbSec - $recentBest;
                        $sideLabel = $side === 'both' ? '' : ' ('.ucfirst($side).')';
                        $insights[] = [
                            'id' => "pb-ready-{$exercise->id}-{$side}",
                            'category' => 'pb_readiness',
                            'severity' => 'positive',
                            'title' => "{$exercise->name}{$sideLabel}: Within {$gap}s of your PB",
                            'detail' => 'Recent holds reached '.PersonalBestService::formatDuration((int) $recentBest).' against a PB of '.PersonalBestService::formatDuration((int) $pbSec).'. Prime time for a PB attempt.',
                            'exercise_id' => $exercise->id,
                        ];
                    }
                }
            }
        }

        // 4. Progression Nudges (3+ consecutive programmed dates hitting >= 100% of target)
        foreach ($activeItems as $item) {
            $exercise = $item->exercise;
            if (! $exercise || $exercise->is_archived) {
                continue;
            }

            $itemLogs = $logs
                ->where('exercise_id', $exercise->id)
                ->groupBy(fn (WorkoutLog $log) => $log->logged_for_date->format('Y-m-d'))
                ->sortKeysDesc()
                ->take(3);

            if ($itemLogs->count() < 3) {
                continue;
            }

            $allHitTarget = $itemLogs->every(function ($dayLogs) use ($exercise, $item) {
                $sidesNeeded = $exercise->isUnilateral()
                    ? [WorkoutLog::SIDE_LEFT, WorkoutLog::SIDE_RIGHT]
                    : [WorkoutLog::SIDE_BOTH];

                foreach ($sidesNeeded as $side) {
                    $sideSets = $dayLogs->where('side', $side);
                    if ($sideSets->count() < $item->target_sets) {
                        return false;
                    }
                    $targetPerSet = $exercise->isTimed()
                        ? (int) ($item->target_duration_seconds ?? 0)
                        : (int) ($item->target_reps ?? 0);

                    if ($targetPerSet > 0) {
                        $hitSets = $sideSets->filter(function (WorkoutLog $log) use ($exercise, $targetPerSet) {
                            $val = $exercise->isTimed() ? (int) $log->duration_seconds : (int) $log->reps;

                            return $val >= $targetPerSet;
                        })->count();

                        if ($hitSets < $item->target_sets) {
                            return false;
                        }
                    }
                }

                return true;
            });

            if ($allHitTarget) {
                $nudge = $exercise->isTimed()
                    ? 'increasing target duration by +5s to +10s'
                    : 'adding +1–2 reps per set or +2.5kg load';
                $insights[] = [
                    'id' => "progress-{$item->id}",
                    'category' => 'progression',
                    'severity' => 'positive',
                    'title' => "{$exercise->name}: Ready to progress ({$item->program?->name})",
                    'detail' => "You hit 100% of your program target on your last 3 sessions. Consider {$nudge}.",
                    'exercise_id' => $exercise->id,
                ];
            }
        }

        // 5. Neglected Exercises (untouched for 14+ days)
        foreach ($exercises as $exercise) {
            $lastLog = $logs->where('exercise_id', $exercise->id)->last();
            if ($lastLog === null) {
                $insights[] = [
                    'id' => "neglected-{$exercise->id}",
                    'category' => 'neglected',
                    'severity' => 'info',
                    'title' => "{$exercise->name}: Not logged yet",
                    'detail' => 'Defined in your Exercise Library with no logged sets yet—try it via Free Log on Today.',
                    'exercise_id' => $exercise->id,
                ];
            } elseif ($lastLog->logged_for_date->lt($fourteenDaysAgo)) {
                $daysAgo = $lastLog->logged_for_date->diffInDays($today);
                $insights[] = [
                    'id' => "neglected-{$exercise->id}",
                    'category' => 'neglected',
                    'severity' => 'info',
                    'title' => "{$exercise->name}: {$daysAgo} days since last session",
                    'detail' => "Last logged on {$lastLog->logged_for_date->format('M j, Y')}. Worth weaving back into your week.",
                    'exercise_id' => $exercise->id,
                ];
            }
        }

        // Summary metrics for the top of Insights page
        $programAdherence = $this->computeProgramAdherence($activeItems, $logs, $today);

        return [
            'summary' => [
                'total_sets_30d' => $logs->filter(fn (WorkoutLog $l) => $l->logged_for_date->gte($thirtyDaysAgo))->count(),
                'pbs_30d' => $logs->filter(fn (WorkoutLog $l) => $l->logged_for_date->gte($thirtyDaysAgo) && $l->is_pb)->count(),
                'active_days_30d' => $logs->toBase()->filter(fn (WorkoutLog $l) => $l->logged_for_date->gte($thirtyDaysAgo))
                    ->map(fn (WorkoutLog $l) => $l->logged_for_date->format('Y-m-d'))
                    ->unique()
                    ->count(),
                'program_adherence_14d' => $programAdherence,
            ],
            'insights' => array_slice($insights, 0, 24),
        ];
    }

    private function computeProgramAdherence($activeItems, $logs, CarbonImmutable $today): ?int
    {
        if ($activeItems->isEmpty()) {
            return null;
        }

        $scheduledPairs = 0;
        $completedPairs = 0;

        for ($offset = 0; $offset < 14; $offset++) {
            $date = $today->subDays($offset);
            $isoDay = $date->dayOfWeekIso;
            $dateStr = $date->format('Y-m-d');

            foreach ($activeItems as $item) {
                if ($item->runsOnIsoDay($isoDay)) {
                    $scheduledPairs++;
                    $done = $logs->contains(
                        fn (WorkoutLog $log) => $log->exercise_id === $item->exercise_id
                            && $log->logged_for_date->format('Y-m-d') === $dateStr
                    );
                    if ($done) {
                        $completedPairs++;
                    }
                }
            }
        }

        if ($scheduledPairs === 0) {
            return null;
        }

        return (int) round(($completedPairs / $scheduledPairs) * 100);
    }
}
