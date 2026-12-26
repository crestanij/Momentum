<?php

namespace App\Services;

use App\Models\DeloadWeek;
use App\Models\Exercise;
use App\Models\ProgramItem;
use App\Models\User;
use App\Models\WorkoutLog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class InsightsService
{
    public function __construct(private readonly PersonalBestService $pbService)
    {
    }

    /**
     * Generate actionable strength, injury-prevention, and mobility insights from training history.
     *
     * @return array<string, mixed>
     */
    public function buildInsights(User $user, int $days = 30): array
    {
        if (! in_array($days, [14, 30, 90], true)) {
            $days = 30;
        }

        $today = CarbonImmutable::today();
        $windowStart = $today->subDays($days);
        $priorWindowStart = $today->subDays($days * 2);
        $fourteenDaysAgo = $today->subDays(14);
        $currentWeekStart = $today->startOfWeek(CarbonImmutable::MONDAY);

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

        $deloadWeekStarts = DeloadWeek::query()
            ->where('user_id', $user->id)
            ->pluck('week_start_date')
            ->map(fn ($d) => CarbonImmutable::parse($d)->format('Y-m-d'))
            ->flip();

        $isDeloadWeek = $deloadWeekStarts->has($currentWeekStart->format('Y-m-d'));

        $strengthImbalanceAlerts = [];
        $insights = [];

        // 1. Unilateral Left vs Right Strength & Volume Imbalance Detection
        foreach ($exercises as $exercise) {
            if (! $exercise->isUnilateral()) {
                continue;
            }

            $recent = $logs->filter(
                fn (WorkoutLog $log) => $log->exercise_id === $exercise->id && $log->logged_for_date->gte($windowStart)
            );

            $leftLogs = $recent->where('side', WorkoutLog::SIDE_LEFT);
            $rightLogs = $recent->where('side', WorkoutLog::SIDE_RIGHT);

            // 1a. Strength / Peak Performance Imbalance (Injury-Risk Spotlight)
            if ($leftLogs->isNotEmpty() && $rightLogs->isNotEmpty()) {
                [$leftPeak, $rightPeak, $formatPeak, $metricDesc] = $this->computeSidePeaks($exercise, $recent, $leftLogs, $rightLogs);

                $maxPeak = max($leftPeak, $rightPeak);
                $minPeak = min($leftPeak, $rightPeak);

                if ($maxPeak > 0 && $minPeak > 0) {
                    $strengthGapPct = (int) round((($maxPeak - $minPeak) / $maxPeak) * 100);
                    if ($strengthGapPct >= 10) {
                        $weaker = $leftPeak < $rightPeak ? 'Left' : 'Right';
                        $stronger = $leftPeak < $rightPeak ? 'Right' : 'Left';
                        $riskLevel = $strengthGapPct >= 20 ? 'high' : 'moderate';

                        $leftBarPct = (int) round(($leftPeak / $maxPeak) * 100);
                        $rightBarPct = (int) round(($rightPeak / $maxPeak) * 100);

                        $injuryNote = $riskLevel === 'high'
                            ? "A {$strengthGapPct}% Left vs Right strength gap significantly increases compensatory strain and tendon/joint injury risk."
                            : "A {$strengthGapPct}% strength gap is worth correcting before heavier loading to avoid compensatory strain.";

                        $actionPlan = $riskLevel === 'high'
                            ? "Start every set on your {$weaker} side, cap your {$stronger} side to the exact same reps/duration, and add 1 extra controlled set for your {$weaker} side."
                            : "Start every set with your {$weaker} side and match your {$stronger} side's working reps/time to let your {$weaker} side catch up.";

                        $strengthImbalanceAlerts[] = [
                            'id' => "imbalance-strength-{$exercise->id}",
                            'exercise_id' => $exercise->id,
                            'exercise_name' => $exercise->name,
                            'risk_level' => $riskLevel,
                            'gap_pct' => $strengthGapPct,
                            'weaker_side' => $weaker,
                            'stronger_side' => $stronger,
                            'metric_label' => $metricDesc,
                            'left_label' => $formatPeak($leftPeak),
                            'right_label' => $formatPeak($rightPeak),
                            'left_bar_pct' => $leftBarPct,
                            'right_bar_pct' => $rightBarPct,
                            'injury_note' => $injuryNote,
                            'action_plan' => $actionPlan,
                        ];

                        $insights[] = [
                            'id' => "imbalance-strength-{$exercise->id}",
                            'category' => 'imbalance_strength',
                            'severity' => $riskLevel === 'high' ? 'danger' : 'warning',
                            'priority' => $riskLevel === 'high' ? 100 + $strengthGapPct : 85 + $strengthGapPct,
                            'title' => "{$exercise->name}: {$weaker} side is {$strengthGapPct}% weaker",
                            'detail' => "Over the last {$days} days, {$stronger} reached {$formatPeak($maxPeak)} vs {$weaker} {$formatPeak($minPeak)} ({$metricDesc}). {$actionPlan}",
                            'exercise_id' => $exercise->id,
                            'stats_side' => 'split',
                        ];
                    }
                }
            }

            // 1b. Volume Imbalance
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
                        'priority' => $gapPct >= 20 ? 75 + min(15, $gapPct) : 55,
                        'title' => "{$exercise->name}: {$lagging} side trails in volume by {$gapPct}%",
                        'detail' => "Over the last {$days} days, {$leading} logged {$maxSide}{$unit} vs {$lagging} {$minSide}{$unit}. Consider starting sets with your {$lagging} side.",
                        'exercise_id' => $exercise->id,
                        'stats_side' => 'split',
                    ];
                }
            }
        }

        usort($strengthImbalanceAlerts, fn (array $a, array $b) => $b['gap_pct'] <=> $a['gap_pct']);

        // 2. Weekly Training Pulse & Volume Spike / Overtraining Warning
        $setsThisWeek = $logs->filter(
            fn (WorkoutLog $l) => $l->logged_for_date->gte($currentWeekStart)
        )->count();

        $pbsThisWeek = $logs->filter(
            fn (WorkoutLog $l) => $l->logged_for_date->gte($currentWeekStart) && $l->is_pb
        )->count();

        $prior4WeekSets = 0;
        for ($w = 1; $w <= 4; $w++) {
            $wStart = $currentWeekStart->subWeeks($w);
            $wEnd = $wStart->addDays(6);
            $prior4WeekSets += $logs->filter(
                fn (WorkoutLog $l) => $l->logged_for_date->gte($wStart) && $l->logged_for_date->lte($wEnd)
            )->count();
        }
        $avgWeeklySets4w = round($prior4WeekSets / 4, 1);
        $setsDeltaPct = $avgWeeklySets4w > 0
            ? (int) round((($setsThisWeek - $avgWeeklySets4w) / $avgWeeklySets4w) * 100)
            : null;

        if (! $isDeloadWeek && $avgWeeklySets4w >= 8 && $setsDeltaPct !== null && $setsDeltaPct >= 40) {
            $insights[] = [
                'id' => 'volume-spike-week',
                'category' => 'volume_spike',
                'severity' => 'warning',
                'priority' => 88,
                'title' => "Weekly volume spike (+{$setsDeltaPct}% vs 4-week average)",
                'detail' => "You've logged {$setsThisWeek} sets so far this week against a 4-week average of {$avgWeeklySets4w} sets/week. Rapid jumps can overload tendons—watch recovery or consider a deload week.",
            ];
        }

        // 3. Progression Nudges (3+ consecutive sessions hitting 100% of target sets, reps/duration, AND weight)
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

                $targetWeight = (float) ($item->target_weight_kg ?? 0);

                foreach ($sidesNeeded as $side) {
                    $sideSets = $dayLogs->where('side', $side);
                    if ($sideSets->count() < $item->target_sets) {
                        return false;
                    }
                    $targetPerSet = $exercise->isTimed()
                        ? (int) ($item->target_duration_seconds ?? 0)
                        : (int) ($item->target_reps ?? 0);

                    $hitSets = $sideSets->filter(function (WorkoutLog $log) use ($exercise, $targetPerSet, $targetWeight) {
                        $val = $exercise->isTimed() ? (int) $log->duration_seconds : (int) $log->reps;
                        $meetsMetric = $targetPerSet <= 0 || $val >= $targetPerSet;
                        $meetsWeight = $targetWeight <= 0 || ((float) $log->weight_kg + 0.001) >= $targetWeight;

                        return $meetsMetric && $meetsWeight;
                    })->count();

                    if ($hitSets < $item->target_sets) {
                        return false;
                    }
                }

                return true;
            });

            if ($allHitTarget) {
                if ($exercise->isTimed()) {
                    $nextDuration = (int) ($item->target_duration_seconds ?? 30) + 5;
                    $suggestedLabel = 'Bump to '.PersonalBestService::formatDuration($nextDuration).' (+5s)';
                    $nudge = 'increasing target duration by +5s';
                    $actionPatch = ['target_duration_seconds' => $nextDuration];
                } elseif ((float) $item->target_weight_kg > 0) {
                    $nextWeight = round((float) $item->target_weight_kg + 2.5, 2);
                    $suggestedLabel = 'Bump to '.PersonalBestService::weightKey($nextWeight).'kg (+2.5kg)';
                    $nudge = 'adding +2.5kg load';
                    $actionPatch = ['target_weight_kg' => $nextWeight];
                } else {
                    $nextReps = (int) ($item->target_reps ?? 10) + 2;
                    $suggestedLabel = "Bump to {$nextReps} reps (+2)";
                    $nudge = 'adding +2 reps per set';
                    $actionPatch = ['target_reps' => $nextReps];
                }

                $insights[] = [
                    'id' => "progress-{$item->id}",
                    'category' => 'progression',
                    'severity' => 'positive',
                    'priority' => 82,
                    'title' => "{$exercise->name}: Ready to progress ({$item->program?->name})",
                    'detail' => "You hit 100% of your target sets, volume, and load on your last 3 sessions. Consider {$nudge}.",
                    'exercise_id' => $exercise->id,
                    'action' => [
                        'type' => 'apply_progression',
                        'program_item_id' => $item->id,
                        'label' => $suggestedLabel,
                        'patch' => $actionPatch,
                    ],
                ];
            }
        }

        // 4. PB Readiness Radar (BOTH Timed Holds/Stretches AND Rep-Based Exercises)
        foreach ($exercises as $exercise) {
            $recent14 = $logs->filter(
                fn (WorkoutLog $log) => $log->exercise_id === $exercise->id && $log->logged_for_date->gte($fourteenDaysAgo)
            );
            if ($recent14->isEmpty()) {
                continue;
            }

            $pbs = $this->pbService->getExercisePbs($user, $exercise);
            foreach ($pbs as $side => $summary) {
                $sideLogs = $recent14->where('side', $side);
                if ($sideLogs->isEmpty()) {
                    continue;
                }
                $sideLabel = $side === 'both' ? '' : ' ('.ucfirst($side).')';

                if ($exercise->isTimed()) {
                    $pbSec = (int) ($summary['overall_duration_pb']['duration_seconds'] ?? 0);
                    if ($pbSec < 15) {
                        continue;
                    }
                    $recentBest = (int) ($sideLogs->max('duration_seconds') ?? 0);
                    if ($recentBest > 0 && $recentBest < $pbSec && $recentBest >= ($pbSec * 0.85)) {
                        $gap = $pbSec - $recentBest;
                        $insights[] = [
                            'id' => "pb-ready-{$exercise->id}-{$side}",
                            'category' => 'pb_readiness',
                            'severity' => 'positive',
                            'priority' => 76,
                            'title' => "{$exercise->name}{$sideLabel}: Within {$gap}s of your PB",
                            'detail' => 'Recent holds reached '.PersonalBestService::formatDuration($recentBest).' against a PB of '.PersonalBestService::formatDuration($pbSec).'. Prime time for a PB attempt.',
                            'exercise_id' => $exercise->id,
                        ];
                    }
                } else {
                    $weightedPb = $summary['weighted_e1rm_pb'] ?? null;
                    if ($weightedPb && (float) $weightedPb['e1rm'] > 0) {
                        $pbE1rm = (float) $weightedPb['e1rm'];
                        $recentBestE1rm = (float) ($sideLogs
                            ->filter(fn (WorkoutLog $l) => (float) $l->weight_kg > 0 && (int) $l->reps > 0)
                            ->map(fn (WorkoutLog $l) => PersonalBestService::epleyE1rm((float) $l->weight_kg, (int) $l->reps))
                            ->max() ?? 0.0);

                        if ($recentBestE1rm > 0 && $recentBestE1rm < $pbE1rm && $recentBestE1rm >= ($pbE1rm * 0.88)) {
                            $gapKg = round($pbE1rm - $recentBestE1rm, 1);
                            $insights[] = [
                                'id' => "pb-ready-{$exercise->id}-{$side}",
                                'category' => 'pb_readiness',
                                'severity' => 'positive',
                                'priority' => 76,
                                'title' => "{$exercise->name}{$sideLabel}: Within {$gapKg}kg e1RM of your PB",
                                'detail' => "Recent working sets hit {$recentBestE1rm}kg e1RM vs your {$pbE1rm}kg all-time PB. One extra rep or small load bump sets a new record.",
                                'exercise_id' => $exercise->id,
                            ];
                        }
                    } elseif (! empty($summary['bodyweight_pb']['reps']) && (int) $summary['bodyweight_pb']['reps'] >= 5) {
                        $pbReps = (int) $summary['bodyweight_pb']['reps'];
                        $recentBestReps = (int) ($sideLogs
                            ->filter(fn (WorkoutLog $l) => (float) $l->weight_kg <= 0)
                            ->max('reps') ?? 0);

                        if ($recentBestReps > 0 && $recentBestReps < $pbReps && $recentBestReps >= ($pbReps * 0.85)) {
                            $gapReps = $pbReps - $recentBestReps;
                            $insights[] = [
                                'id' => "pb-ready-{$exercise->id}-{$side}",
                                'category' => 'pb_readiness',
                                'severity' => 'positive',
                                'priority' => 74,
                                'title' => "{$exercise->name}{$sideLabel}: Within {$gapReps} reps of your BW PB",
                                'detail' => "Recent sets reached {$recentBestReps} reps against your {$pbReps}-rep bodyweight PB. You're right on the doorstep.",
                                'exercise_id' => $exercise->id,
                            ];
                        }
                    }
                }
            }
        }

        // 5. Strength/Endurance Velocity & Plateau Detection (Current Window vs Prior Window)
        foreach ($exercises as $exercise) {
            $currentLogs = $logs->filter(
                fn (WorkoutLog $l) => $l->exercise_id === $exercise->id && $l->logged_for_date->gte($windowStart)
            );
            $priorLogs = $logs->filter(
                fn (WorkoutLog $l) => $l->exercise_id === $exercise->id
                    && $l->logged_for_date->gte($priorWindowStart)
                    && $l->logged_for_date->lt($windowStart)
            );

            if ($currentLogs->isEmpty() || $priorLogs->isEmpty()) {
                continue;
            }

            $currentSessions = $currentLogs->toBase()->map(fn (WorkoutLog $l) => $l->logged_for_date->format('Y-m-d'))->unique()->count();
            $currentPeak = $this->overallPeakPerformance($exercise, $currentLogs);
            $priorPeak = $this->overallPeakPerformance($exercise, $priorLogs);

            if ($priorPeak['value'] <= 0 || $currentPeak['value'] <= 0) {
                continue;
            }

            $changePct = (int) round((($currentPeak['value'] - $priorPeak['value']) / $priorPeak['value']) * 100);

            if ($changePct >= 8) {
                $insights[] = [
                    'id' => "velocity-{$exercise->id}",
                    'category' => 'strength_velocity',
                    'severity' => 'positive',
                    'priority' => 70 + min(10, (int) ($changePct / 2)),
                    'title' => "{$exercise->name}: Peak {$currentPeak['metric']} up +{$changePct}%",
                    'detail' => "Improved from {$priorPeak['label']} to {$currentPeak['label']} compared to the prior {$days}-day block.",
                    'exercise_id' => $exercise->id,
                ];
            } elseif ($currentSessions >= 4 && $changePct <= 1 && $changePct >= -15) {
                $insights[] = [
                    'id' => "plateau-{$exercise->id}",
                    'category' => 'plateau',
                    'severity' => 'info',
                    'priority' => 64,
                    'title' => "{$exercise->name}: Performance plateaued over {$days} days",
                    'detail' => "Logged {$currentSessions} sessions recently with peak {$currentPeak['metric']} flat at {$currentPeak['label']} (vs {$priorPeak['label']} prior). Try varying rep range, tempo, or taking a brief deload.",
                    'exercise_id' => $exercise->id,
                ];
            }
        }

        // 6. Schedule Friction Patterns (Fixed weekday routinely missed >= 60% over last 4 weeks, excluding deload weeks)
        $dayNames = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
        foreach ($activeItems as $item) {
            if ($item->isFlexible() || ! $item->exercise || $item->exercise->is_archived) {
                continue;
            }

            foreach (array_map('intval', $item->days_of_week ?? []) as $isoDay) {
                $scheduledCount = 0;
                $missedCount = 0;

                for ($w = 1; $w <= 4; $w++) {
                    $wStart = $currentWeekStart->subWeeks($w);
                    if ($deloadWeekStarts->has($wStart->format('Y-m-d'))) {
                        continue;
                    }
                    $targetDate = $wStart->addDays($isoDay - 1);
                    $scheduledCount++;

                    $didLog = $logs->contains(
                        fn (WorkoutLog $l) => $l->exercise_id === $item->exercise_id
                            && $l->logged_for_date->format('Y-m-d') === $targetDate->format('Y-m-d')
                    );
                    if (! $didLog) {
                        $missedCount++;
                    }
                }

                if ($scheduledCount >= 3 && ($missedCount / $scheduledCount) >= 0.75) {
                    $dayLabel = $dayNames[$isoDay] ?? "Day {$isoDay}";
                    $insights[] = [
                        'id' => "friction-{$item->id}-{$isoDay}",
                        'category' => 'schedule_friction',
                        'severity' => 'info',
                        'priority' => 62,
                        'title' => "{$item->exercise->name}: Missed {$missedCount} of last {$scheduledCount} {$dayLabel}s",
                        'detail' => "{$dayLabel} seems to be a friction day for this exercise. Consider shifting it to another day or switching it to Flexible (N× / week) in Programmes.",
                        'exercise_id' => $item->exercise_id,
                    ];
                }
            }
        }

        // 7. De-noised Monthly Comparison Pace Forecast (day >= 5 and >= 10% delta)
        $currentMonthKey = $today->format('Y-m');
        $lastMonthKey = $today->subMonthNoOverflow()->format('Y-m');
        $dayOfMonth = $today->day;
        $daysInCurrentMonth = $today->daysInMonth;

        if ($dayOfMonth >= 5) {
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
                    $deltaPct = (int) round((abs($diff) / $lastMonthSameDay) * 100);
                    if ($deltaPct < 10) {
                        continue;
                    }

                    $projected = (int) round(($currentToDate / $dayOfMonth) * $daysInCurrentMonth);
                    $unit = $exercise->isTimed() ? 's' : ' reps';
                    if ($diff > 0) {
                        $insights[] = [
                            'id' => "monthly-ahead-{$exercise->id}",
                            'category' => 'monthly_comparison',
                            'severity' => 'positive',
                            'priority' => 50,
                            'title' => "{$exercise->name}: Ahead of last month (+{$deltaPct}%)",
                            'detail' => "At day {$dayOfMonth}, you're at {$currentToDate}{$unit} vs {$lastMonthSameDay}{$unit} last month — projecting ~{$projected}{$unit} by month-end.",
                            'exercise_id' => $exercise->id,
                        ];
                    } else {
                        $behind = abs($diff);
                        $insights[] = [
                            'id' => "monthly-behind-{$exercise->id}",
                            'category' => 'monthly_comparison',
                            'severity' => 'info',
                            'priority' => 48,
                            'title' => "{$exercise->name}: {$behind}{$unit} (-{$deltaPct}%) behind last month",
                            'detail' => "You've logged {$currentToDate}{$unit} so far this month vs {$lastMonthSameDay}{$unit} by day {$dayOfMonth} last month (projecting ~{$projected}{$unit}).",
                            'exercise_id' => $exercise->id,
                        ];
                    }
                }
            }
        }

        // 8. Neglected Exercises (untouched for 14+ days — lowest priority so they never hide warnings)
        foreach ($exercises as $exercise) {
            $lastLog = $logs->where('exercise_id', $exercise->id)->last();
            if ($lastLog === null) {
                $insights[] = [
                    'id' => "neglected-{$exercise->id}",
                    'category' => 'neglected',
                    'severity' => 'info',
                    'priority' => 20,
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
                    'priority' => 25,
                    'title' => "{$exercise->name}: {$daysAgo} days since last session",
                    'detail' => "Last logged on {$lastLog->logged_for_date->format('M j, Y')}. Worth weaving back into your week.",
                    'exercise_id' => $exercise->id,
                ];
            }
        }

        // Sort insights by priority descending
        usort($insights, fn (array $a, array $b) => ($b['priority'] ?? 0) <=> ($a['priority'] ?? 0));

        // Accurate Programme Adherence (deload-protected, set-level for fixed & quota-level for flexible)
        $programAdherence = $this->computeProgramAdherence($activeItems, $logs, $today, $deloadWeekStarts);

        // Build concise Weekly Training Pulse headline
        if ($isDeloadWeek) {
            $pulseHeadline = "Deload week active — {$setsThisWeek} light sets logged so far while your streak and adherence remain protected.";
        } elseif ($setsThisWeek === 0) {
            $pulseHeadline = 'No sets logged yet this week. Open Today to kick off your first session.';
        } elseif ($setsDeltaPct !== null && $setsDeltaPct >= 15) {
            $pulseHeadline = "Strong week: {$setsThisWeek} sets logged (+{$setsDeltaPct}% vs your 4-week average)".($pbsThisWeek > 0 ? " with {$pbsThisWeek} new PB".($pbsThisWeek === 1 ? '' : 's').'!' : '.');
        } elseif ($setsDeltaPct !== null && $setsDeltaPct <= -20) {
            $pulseHeadline = "Lighter week so far ({$setsThisWeek} sets vs {$avgWeeklySets4w} avg). Plenty of room to catch up or mark a deload week.";
        } else {
            $pulseHeadline = "Steady week: {$setsThisWeek} sets logged".($avgWeeklySets4w > 0 ? " (4-week avg: {$avgWeeklySets4w})" : '').($pbsThisWeek > 0 ? " and {$pbsThisWeek} new PB".($pbsThisWeek === 1 ? '' : 's').'!' : '.');
        }

        $windowLogs = $logs->filter(fn (WorkoutLog $l) => $l->logged_for_date->gte($windowStart));

        return [
            'days' => $days,
            'pulse' => [
                'sets_this_week' => $setsThisWeek,
                'avg_weekly_sets_4w' => $avgWeeklySets4w,
                'sets_delta_pct' => $setsDeltaPct,
                'pbs_this_week' => $pbsThisWeek,
                'is_deload_week' => $isDeloadWeek,
                'headline' => $pulseHeadline,
            ],
            'summary' => [
                'total_sets_30d' => $windowLogs->count(),
                'pbs_30d' => $windowLogs->where('is_pb', true)->count(),
                'active_days_30d' => $windowLogs->toBase()
                    ->map(fn (WorkoutLog $l) => $l->logged_for_date->format('Y-m-d'))
                    ->unique()
                    ->count(),
                'program_adherence_14d' => $programAdherence,
                'high_risk_imbalances' => count(array_filter($strengthImbalanceAlerts, fn ($a) => $a['risk_level'] === 'high')),
            ],
            'strength_imbalance_alerts' => $strengthImbalanceAlerts,
            'insights' => array_slice($insights, 0, 50),
        ];
    }

    /**
     * @return array{0: float, 1: float, 2: callable(float): string, 3: string}
     */
    private function computeSidePeaks(
        Exercise $exercise,
        Collection $recent,
        Collection $leftLogs,
        Collection $rightLogs,
    ): array {
        if ($exercise->isTimed()) {
            $leftPeak = (float) ($leftLogs->max('duration_seconds') ?? 0);
            $rightPeak = (float) ($rightLogs->max('duration_seconds') ?? 0);
            $formatPeak = fn (float $v): string => PersonalBestService::formatDuration((int) round($v));

            return [$leftPeak, $rightPeak, $formatPeak, 'longest hold'];
        }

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

            return [$leftPeak, $rightPeak, $formatPeak, 'peak estimated 1RM'];
        }

        $leftPeak = (float) ($leftLogs->max('reps') ?? 0);
        $rightPeak = (float) ($rightLogs->max('reps') ?? 0);
        $formatPeak = fn (float $v): string => ((int) round($v)).' reps';

        return [$leftPeak, $rightPeak, $formatPeak, 'best single set'];
    }

    /**
     * @return array{value: float, label: string, metric: string}
     */
    private function overallPeakPerformance(Exercise $exercise, Collection $logs): array
    {
        if ($exercise->isTimed()) {
            $best = (float) ($logs->max('duration_seconds') ?? 0);

            return [
                'value' => $best,
                'label' => PersonalBestService::formatDuration((int) round($best)),
                'metric' => 'hold',
            ];
        }

        $weighted = $logs->filter(fn (WorkoutLog $l) => (float) $l->weight_kg > 0 && (int) $l->reps > 0);
        if ($weighted->isNotEmpty()) {
            $best = (float) ($weighted
                ->map(fn (WorkoutLog $l) => PersonalBestService::epleyE1rm((float) $l->weight_kg, (int) $l->reps))
                ->max() ?? 0.0);

            return [
                'value' => $best,
                'label' => round($best, 1).'kg e1RM',
                'metric' => 'e1RM',
            ];
        }

        $best = (float) ($logs->max('reps') ?? 0);

        return [
            'value' => $best,
            'label' => ((int) round($best)).' reps',
            'metric' => 'set',
        ];
    }

    private function computeProgramAdherence(
        Collection $activeItems,
        Collection $logs,
        CarbonImmutable $today,
        Collection $deloadWeekStarts,
    ): ?int {
        if ($activeItems->isEmpty()) {
            return null;
        }

        $expectedUnits = 0.0;
        $completedUnits = 0.0;

        // 1. Fixed-day items: exact set-level completion over last 14 days (excluding deload weeks)
        for ($offset = 0; $offset < 14; $offset++) {
            $date = $today->subDays($offset);
            $weekStartKey = DeloadWeek::isoWeekStartFor($date);
            if ($deloadWeekStarts->has($weekStartKey)) {
                continue;
            }

            $isoDay = $date->dayOfWeekIso;
            $dateStr = $date->format('Y-m-d');

            foreach ($activeItems as $item) {
                if ($item->isFlexible() || ! $item->exercise || ! $item->runsOnIsoDay($isoDay)) {
                    continue;
                }

                $targetSets = max(1, (int) $item->target_sets);
                $dayLogs = $logs->filter(
                    fn (WorkoutLog $l) => $l->exercise_id === $item->exercise_id
                        && $l->logged_for_date->format('Y-m-d') === $dateStr
                );

                if ($item->exercise->isUnilateral()) {
                    $expectedUnits += $targetSets * 2;
                    $leftDone = min($targetSets, $dayLogs->where('side', WorkoutLog::SIDE_LEFT)->count());
                    $rightDone = min($targetSets, $dayLogs->where('side', WorkoutLog::SIDE_RIGHT)->count());
                    $completedUnits += $leftDone + $rightDone;
                } else {
                    $expectedUnits += $targetSets;
                    $completedUnits += min($targetSets, $dayLogs->count());
                }
            }
        }

        // 2. Flexible items: weekly session quota over last 2 non-deload ISO weeks
        $currentWeekStart = $today->startOfWeek(CarbonImmutable::MONDAY);
        foreach ([0, 1] as $weekOffset) {
            $wStart = $currentWeekStart->subWeeks($weekOffset);
            if ($deloadWeekStarts->has($wStart->format('Y-m-d'))) {
                continue;
            }
            $wEnd = $wStart->addDays(6);

            foreach ($activeItems as $item) {
                if (! $item->isFlexible() || ! $item->exercise) {
                    continue;
                }
                $quota = max(1, (int) ($item->weekly_target_sessions ?? 3));
                $sessionsDone = $logs
                    ->filter(
                        fn (WorkoutLog $l) => $l->exercise_id === $item->exercise_id
                            && $l->logged_for_date->gte($wStart)
                            && $l->logged_for_date->lte($wEnd)
                    )
                    ->toBase()
                    ->map(fn (WorkoutLog $l) => $l->logged_for_date->format('Y-m-d'))
                    ->unique()
                    ->count();

                $expectedUnits += $quota;
                $completedUnits += min($quota, $sessionsDone);
            }
        }

        if ($expectedUnits <= 0) {
            return null;
        }

        return (int) round(($completedUnits / $expectedUnits) * 100);
    }
}
