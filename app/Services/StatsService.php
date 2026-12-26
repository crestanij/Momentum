<?php

namespace App\Services;

use App\Models\DeloadWeek;
use App\Models\Exercise;
use App\Models\ProgramItem;
use App\Models\User;
use App\Models\WorkoutLog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class StatsService
{
    public function __construct(private readonly PersonalBestService $pbService)
    {
    }

    /**
     * Build cross-exercise Global Overview stats, streaks, 12-week trend, annual heatmap, and PB feed.
     *
     * @return array<string, mixed>
     */
    public function getGlobalOverview(User $user): array
    {
        $today = CarbonImmutable::today();
        $thirtyDaysAgo = $today->subDays(30);
        $yearStart = $today->subDays(364);

        $allLogs = WorkoutLog::query()
            ->where('user_id', $user->id)
            ->with('exercise:id,name,type,laterality')
            ->orderBy('logged_for_date')
            ->orderBy('logged_at')
            ->orderBy('id')
            ->get();

        $deloadWeekStarts = DeloadWeek::query()
            ->where('user_id', $user->id)
            ->pluck('week_start_date')
            ->map(fn ($d) => CarbonImmutable::parse($d)->format('Y-m-d'))
            ->flip();

        $logs30d = $allLogs->filter(fn (WorkoutLog $l) => $l->logged_for_date->gte($thirtyDaysAgo));

        $activeDays30d = $logs30d->toBase()
            ->map(fn (WorkoutLog $l) => $l->logged_for_date->format('Y-m-d'))
            ->unique()
            ->count();

        $activeDaysAllTime = $allLogs->toBase()
            ->map(fn (WorkoutLog $l) => $l->logged_for_date->format('Y-m-d'))
            ->unique()
            ->count();

        // Weekly Streak (consecutive ISO weeks with >= 1 logged session; deload weeks preserve streak)
        $loggedWeeks = $allLogs->toBase()
            ->map(fn (WorkoutLog $l) => DeloadWeek::isoWeekStartFor(CarbonImmutable::parse($l->logged_for_date)))
            ->unique()
            ->flip();

        $currentWeekStart = $today->startOfWeek(CarbonImmutable::MONDAY);
        $weeklyStreak = 0;
        $cursor = $currentWeekStart;

        // If current week has no logs yet and isn't a deload, start counting from last week so streak doesn't prematurely reset mid-week
        $currentKey = $cursor->format('Y-m-d');
        if (! $loggedWeeks->has($currentKey) && ! $deloadWeekStarts->has($currentKey)) {
            $cursor = $cursor->subWeek();
        }

        for ($i = 0; $i < 104; $i++) {
            $key = $cursor->format('Y-m-d');
            if ($loggedWeeks->has($key)) {
                $weeklyStreak++;
                $cursor = $cursor->subWeek();
            } elseif ($deloadWeekStarts->has($key)) {
                // Deload week protects the streak without breaking it
                $cursor = $cursor->subWeek();
            } else {
                break;
            }
        }

        // Last 12 weeks trend (sets & active days per week)
        $weeklyTrend = [];
        for ($w = 11; $w >= 0; $w--) {
            $wStart = $currentWeekStart->subWeeks($w);
            $wEnd = $wStart->addDays(6);
            $wKey = $wStart->format('Y-m-d');

            $wLogs = $allLogs->filter(
                fn (WorkoutLog $l) => $l->logged_for_date->gte($wStart) && $l->logged_for_date->lte($wEnd)
            );
            $wDays = $wLogs->toBase()
                ->map(fn (WorkoutLog $l) => $l->logged_for_date->format('Y-m-d'))
                ->unique()
                ->count();

            $weeklyTrend[] = [
                'week_start' => $wKey,
                'label' => $wStart->format('M j'),
                'sets' => $wLogs->count(),
                'active_days' => $wDays,
                'pbs' => $wLogs->where('is_pb', true)->count(),
                'is_deload' => $deloadWeekStarts->has($wKey),
            ];
        }

        // Global 12-month heatmap (total sets per day across all exercises)
        $dailySets = [];
        foreach ($allLogs as $log) {
            if ($log->logged_for_date->lt($yearStart)) {
                continue;
            }
            $dateStr = $log->logged_for_date->format('Y-m-d');
            $dailySets[$dateStr] = ($dailySets[$dateStr] ?? 0) + 1;
        }

        $heatmapPoints = [];
        $heatmapMax = 0;
        foreach ($dailySets as $dateStr => $count) {
            $heatmapPoints[] = [$dateStr, $count];
            if ($count > $heatmapMax) {
                $heatmapMax = $count;
            }
        }

        // Recent PB Trophy Feed (last 15 chronological PBs across all exercises)
        $recentPbs = $allLogs
            ->filter(fn (WorkoutLog $l) => $l->is_pb && $l->exercise !== null)
            ->sortByDesc(fn (WorkoutLog $l) => $l->logged_for_date->format('Y-m-d').' '.$l->logged_at->format('H:i:s').' '.str_pad((string) $l->id, 10, '0', STR_PAD_LEFT))
            ->take(15)
            ->values()
            ->map(function (WorkoutLog $log): array {
                $ex = $log->exercise;
                if ($ex->isTimed()) {
                    $metric = PersonalBestService::formatDuration((int) ($log->duration_seconds ?? 0));
                    if ((float) $log->weight_kg > 0) {
                        $metric .= ' @ '.PersonalBestService::weightKey((float) $log->weight_kg).'kg';
                    }
                } else {
                    $reps = (int) ($log->reps ?? 0);
                    $weight = (float) $log->weight_kg;
                    if ($weight > 0) {
                        $e1rm = PersonalBestService::epleyE1rm($weight, $reps);
                        $metric = "{$reps} × ".PersonalBestService::weightKey($weight)."kg ({$e1rm}kg e1RM)";
                    } else {
                        $metric = "{$reps} reps · BW";
                    }
                }

                return [
                    'id' => $log->id,
                    'exercise_id' => $ex->id,
                    'exercise_name' => $ex->name,
                    'exercise_type' => $ex->type,
                    'side' => $log->side,
                    'date' => $log->logged_for_date->format('Y-m-d'),
                    'metric' => $metric,
                ];
            })
            ->all();

        // Top exercises in last 30 days
        $topExercises = $logs30d
            ->filter(fn (WorkoutLog $l) => $l->exercise !== null)
            ->groupBy('exercise_id')
            ->map(function (Collection $group): array {
                $ex = $group->first()->exercise;
                $sessions = $group->toBase()->map(fn (WorkoutLog $l) => $l->logged_for_date->format('Y-m-d'))->unique()->count();

                return [
                    'exercise_id' => $ex->id,
                    'name' => $ex->name,
                    'type' => $ex->type,
                    'sets' => $group->count(),
                    'sessions' => $sessions,
                    'pbs' => $group->where('is_pb', true)->count(),
                ];
            })
            ->sortByDesc('sets')
            ->take(8)
            ->values()
            ->all();

        return [
            'kpis' => [
                'weekly_streak' => $weeklyStreak,
                'is_deload_week' => $deloadWeekStarts->has($currentKey),
                'sets_30d' => $logs30d->count(),
                'sets_all_time' => $allLogs->count(),
                'active_days_30d' => $activeDays30d,
                'active_days_all_time' => $activeDaysAllTime,
                'pbs_30d' => $logs30d->where('is_pb', true)->count(),
                'pbs_all_time' => $allLogs->where('is_pb', true)->count(),
            ],
            'weekly_trend' => $weeklyTrend,
            'heatmap' => [
                'range' => [$yearStart->format('Y-m-d'), $today->format('Y-m-d')],
                'points' => $heatmapPoints,
                'max' => $heatmapMax,
            ],
            'recent_pbs' => $recentPbs,
            'top_exercises_30d' => $topExercises,
        ];
    }

    /**
     * Build all Stats page charts and KPIs for an exercise.
     *
     * @return array<string, mixed>
     */
    public function getExerciseStats(
        User $user,
        Exercise $exercise,
        string $sideFilter = 'combined',
        string $metric = 'volume',
        ?string $barMonth = null,
    ): array {
        $today = CarbonImmutable::today();
        $currentMonthKey = $today->format('Y-m');
        $selectedBarMonth = $barMonth && preg_match('/^\d{4}-\d{2}$/', $barMonth)
            ? $barMonth
            : $currentMonthKey;

        $allLogs = WorkoutLog::query()
            ->where('user_id', $user->id)
            ->where('exercise_id', $exercise->id)
            ->orderBy('logged_for_date')
            ->orderBy('logged_at')
            ->get();

        $hasWeightedLogs = $allLogs->contains(fn (WorkoutLog $log) => (float) $log->weight_kg > 0);
        if ($exercise->isTimed() || ! $hasWeightedLogs) {
            $metric = 'volume';
        }

        $filteredLogs = $this->filterLogsBySide($allLogs, $exercise, $sideFilter);

        $worm = $this->buildWormSeries($exercise, $filteredLogs, $allLogs, $sideFilter, $metric, $today);
        $dailyBars = $this->buildMonthlyDailyBars($exercise, $allLogs, $selectedBarMonth, $metric);
        $heatmap = $this->buildAnnualHeatmap($exercise, $filteredLogs, $metric, $today);
        $kpis = $this->buildKpis($user, $exercise, $filteredLogs, $worm['monthly_totals'], $currentMonthKey, $today);

        $availableMonths = $allLogs
            ->toBase()
            ->map(fn (WorkoutLog $log) => $log->logged_for_date->format('Y-m'))
            ->push($currentMonthKey)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        return [
            'exercise' => [
                'id' => $exercise->id,
                'name' => $exercise->name,
                'type' => $exercise->type,
                'laterality' => $exercise->laterality,
                'default_weight_kg' => $exercise->default_weight_kg,
            ],
            'filters' => [
                'side' => $sideFilter,
                'metric' => $metric,
                'bar_month' => $selectedBarMonth,
            ],
            'unit_label' => $this->unitLabel($exercise, $metric),
            'has_weighted_logs' => $hasWeightedLogs,
            'available_months' => $availableMonths,
            'worm' => $worm,
            'daily_bars' => $dailyBars,
            'heatmap' => $heatmap,
            'kpis' => $kpis,
        ];
    }

    private function filterLogsBySide(Collection $logs, Exercise $exercise, string $sideFilter): Collection
    {
        if (! $exercise->isUnilateral()) {
            return $logs;
        }

        return match ($sideFilter) {
            'left' => $logs->where('side', WorkoutLog::SIDE_LEFT)->values(),
            'right' => $logs->where('side', WorkoutLog::SIDE_RIGHT)->values(),
            default => $logs,
        };
    }

    private function logValue(Exercise $exercise, WorkoutLog $log, string $metric): float
    {
        if ($exercise->isTimed()) {
            return (float) ($log->duration_seconds ?? 0);
        }

        $reps = (float) ($log->reps ?? 0);
        if ($metric === 'load') {
            return round($reps * (float) $log->weight_kg, 2);
        }

        return $reps;
    }

    private function unitLabel(Exercise $exercise, string $metric): string
    {
        if ($exercise->isTimed()) {
            return 'seconds';
        }

        return $metric === 'load' ? 'kg load' : 'reps';
    }

    /**
     * Build Catch-the-Worm cumulative monthly curves (1..31).
     *
     * @return array<string, mixed>
     */
    private function buildWormSeries(
        Exercise $exercise,
        Collection $filteredLogs,
        Collection $allLogs,
        string $sideFilter,
        string $metric,
        CarbonImmutable $today,
    ): array {
        $currentMonthKey = $today->format('Y-m');
        $byMonthDay = [];

        foreach ($filteredLogs as $log) {
            $monthKey = $log->logged_for_date->format('Y-m');
            $day = (int) $log->logged_for_date->day;
            $byMonthDay[$monthKey][$day] = ($byMonthDay[$monthKey][$day] ?? 0.0) + $this->logValue($exercise, $log, $metric);
        }

        if (! isset($byMonthDay[$currentMonthKey])) {
            $byMonthDay[$currentMonthKey] = [];
        }

        krsort($byMonthDay);

        $series = [];
        $monthlyTotals = [];

        foreach ($byMonthDay as $monthKey => $daysMap) {
            $monthDate = CarbonImmutable::createFromFormat('!Y-m', $monthKey)->startOfMonth();
            $isCurrent = $monthKey === $currentMonthKey;
            $limitDay = $isCurrent ? $today->day : $monthDate->daysInMonth;

            $cumulative = [];
            $running = 0.0;

            for ($d = 1; $d <= 31; $d++) {
                if ($d <= $limitDay) {
                    $running += $daysMap[$d] ?? 0.0;
                    $cumulative[] = round($running, 2);
                } else {
                    $cumulative[] = null;
                }
            }

            $monthlyTotals[$monthKey] = round($running, 2);

            $series[] = [
                'month' => $monthKey,
                'label' => $monthDate->format('M Y'),
                'is_current' => $isCurrent,
                'total' => round($running, 2),
                'data' => $cumulative,
            ];
        }

        // Optional split overlay for unilateral exercises: current month Left vs Right
        $splitSeries = [];
        if ($exercise->isUnilateral() && $sideFilter === 'split') {
            foreach ([WorkoutLog::SIDE_LEFT => 'This Month · Left', WorkoutLog::SIDE_RIGHT => 'This Month · Right'] as $side => $label) {
                $sideDays = [];
                foreach ($allLogs as $log) {
                    if ($log->side === $side && $log->logged_for_date->format('Y-m') === $currentMonthKey) {
                        $day = (int) $log->logged_for_date->day;
                        $sideDays[$day] = ($sideDays[$day] ?? 0.0) + $this->logValue($exercise, $log, $metric);
                    }
                }
                $running = 0.0;
                $data = [];
                for ($d = 1; $d <= 31; $d++) {
                    if ($d <= $today->day) {
                        $running += $sideDays[$d] ?? 0.0;
                        $data[] = round($running, 2);
                    } else {
                        $data[] = null;
                    }
                }
                $splitSeries[] = [
                    'side' => $side,
                    'label' => $label,
                    'total' => round($running, 2),
                    'data' => $data,
                ];
            }
        }

        $targetPace = $this->buildTargetPaceSeries($exercise, $sideFilter, $metric, $today);

        return [
            'days' => range(1, 31),
            'series' => $series,
            'split_series' => $splitSeries,
            'target_pace' => $targetPace,
            'monthly_totals' => $monthlyTotals,
        ];
    }

    /**
     * Compute expected cumulative monthly volume curve if exercise is in an active program.
     *
     * @return array<int, float|null>|null
     */
    private function buildTargetPaceSeries(
        Exercise $exercise,
        string $sideFilter,
        string $metric,
        CarbonImmutable $today,
    ): ?array {
        $activeItems = ProgramItem::query()
            ->where('exercise_id', $exercise->id)
            ->whereHas('program', fn ($q) => $q->where('is_active', true))
            ->get();

        if ($activeItems->isEmpty()) {
            return null;
        }

        $sideMultiplier = 1;
        if ($exercise->isUnilateral() && $sideFilter === 'combined') {
            $sideMultiplier = 2;
        }

        $monthStart = $today->startOfMonth();
        $daysInMonth = $monthStart->daysInMonth;
        $running = 0.0;
        $data = [];

        for ($d = 1; $d <= 31; $d++) {
            if ($d > $daysInMonth) {
                $data[] = null;
                continue;
            }
            $date = $monthStart->day($d);
            $isoDay = $date->dayOfWeekIso;

            foreach ($activeItems as $item) {
                if ($exercise->isTimed()) {
                    $perSet = (float) ($item->target_duration_seconds ?? 0);
                } else {
                    $reps = (float) ($item->target_reps ?? 0);
                    $perSet = $metric === 'load' ? $reps * (float) $item->target_weight_kg : $reps;
                }
                $sessionVolume = $item->target_sets * $perSet * $sideMultiplier;

                if ($item->isFlexible()) {
                    $weeklyFreq = max(1, min(7, (int) ($item->weekly_target_sessions ?? 3)));
                    $running += $sessionVolume * ($weeklyFreq / 7);
                } elseif ($item->runsOnIsoDay($isoDay)) {
                    $running += $sessionVolume;
                }
            }
            $data[] = round($running, 2);
        }

        return $running > 0 ? $data : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildMonthlyDailyBars(
        Exercise $exercise,
        Collection $allLogs,
        string $monthKey,
        string $metric,
    ): array {
        $monthDate = CarbonImmutable::createFromFormat('!Y-m', $monthKey)->startOfMonth();
        $daysInMonth = $monthDate->daysInMonth;

        $left = array_fill(1, $daysInMonth, 0.0);
        $right = array_fill(1, $daysInMonth, 0.0);
        $both = array_fill(1, $daysInMonth, 0.0);

        foreach ($allLogs as $log) {
            if ($log->logged_for_date->format('Y-m') !== $monthKey) {
                continue;
            }
            $day = (int) $log->logged_for_date->day;
            $val = $this->logValue($exercise, $log, $metric);

            if ($log->side === WorkoutLog::SIDE_LEFT) {
                $left[$day] += $val;
            } elseif ($log->side === WorkoutLog::SIDE_RIGHT) {
                $right[$day] += $val;
            } else {
                $both[$day] += $val;
            }
        }

        return [
            'month' => $monthKey,
            'label' => $monthDate->format('F Y'),
            'days' => range(1, $daysInMonth),
            'is_unilateral' => $exercise->isUnilateral(),
            'both' => array_map(fn ($v) => round($v, 2), array_values($both)),
            'left' => array_map(fn ($v) => round($v, 2), array_values($left)),
            'right' => array_map(fn ($v) => round($v, 2), array_values($right)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildAnnualHeatmap(
        Exercise $exercise,
        Collection $filteredLogs,
        string $metric,
        CarbonImmutable $today,
    ): array {
        $start = $today->subDays(364);
        $daily = [];

        foreach ($filteredLogs as $log) {
            if ($log->logged_for_date->lt($start)) {
                continue;
            }
            $dateStr = $log->logged_for_date->format('Y-m-d');
            $daily[$dateStr] = ($daily[$dateStr] ?? 0.0) + $this->logValue($exercise, $log, $metric);
        }

        $points = [];
        $max = 0.0;
        foreach ($daily as $dateStr => $val) {
            $rounded = round($val, 2);
            $points[] = [$dateStr, $rounded];
            if ($rounded > $max) {
                $max = $rounded;
            }
        }

        return [
            'range' => [$start->format('Y-m-d'), $today->format('Y-m-d')],
            'points' => $points,
            'max' => $max,
        ];
    }

    /**
     * @param  array<string, float>  $monthlyTotals
     * @return array<string, mixed>
     */
    private function buildKpis(
        User $user,
        Exercise $exercise,
        Collection $filteredLogs,
        array $monthlyTotals,
        string $currentMonthKey,
        CarbonImmutable $today,
    ): array {
        $currentMonthTotal = $monthlyTotals[$currentMonthKey] ?? 0.0;

        $bestMonthKey = null;
        $bestMonthTotal = 0.0;
        foreach ($monthlyTotals as $monthKey => $total) {
            if ($total > 0 && $total >= $bestMonthTotal) {
                $bestMonthTotal = $total;
                $bestMonthKey = $monthKey;
            }
        }

        $sessionsThisMonth = $filteredLogs
            ->toBase()
            ->filter(fn (WorkoutLog $log) => $log->logged_for_date->format('Y-m') === $currentMonthKey)
            ->map(fn (WorkoutLog $log) => $log->logged_for_date->format('Y-m-d'))
            ->unique()
            ->count();

        $allSessions = $filteredLogs
            ->toBase()
            ->map(fn (WorkoutLog $log) => $log->logged_for_date->format('Y-m-d'))
            ->unique()
            ->count();

        $lastLogged = $filteredLogs->last()?->logged_for_date?->format('Y-m-d');

        return [
            'pbs' => $this->pbService->getExercisePbs($user, $exercise),
            'current_month_total' => $currentMonthTotal,
            'best_month' => $bestMonthKey ? [
                'month' => $bestMonthKey,
                'label' => CarbonImmutable::createFromFormat('!Y-m', $bestMonthKey)->format('M Y'),
                'total' => $bestMonthTotal,
            ] : null,
            'sessions_this_month' => $sessionsThisMonth,
            'total_sessions' => $allSessions,
            'last_logged_date' => $lastLogged,
        ];
    }
}
