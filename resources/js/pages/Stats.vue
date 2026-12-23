<script setup lang="ts">
import EChart from '@/components/charts/EChart.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import { exerciseTypeLabel, formatDuration, formatPbDate, isTimedType } from '@/lib/momentum';
import type { BreadcrumbItem, ExercisePbs, ExerciseType, Laterality } from '@/types';
import { index as exercisesIndex } from '@routes/exercises/index';
import { index as historyIndex } from '@routes/history/index';
import { index as statsIndex } from '@routes/stats/index';
import { Head, Link, router } from '@inertiajs/vue3';
import { BarChart3, Calendar, ChevronLeft, ChevronRight, Flame, Trophy } from '@lucide/vue';
import type { EChartsOption } from 'echarts';
import { computed, ref, watch } from 'vue';

interface ExerciseOption {
    id: number;
    name: string;
    type: ExerciseType;
    laterality: Laterality;
    is_archived: boolean;
}

interface WormSeriesItem {
    month: string;
    label: string;
    is_current: boolean;
    total: number;
    data: (number | null)[];
}

interface StatsPayload {
    exercise: {
        id: number;
        name: string;
        type: ExerciseType;
        laterality: Laterality;
        default_weight_kg: number;
    };
    filters: {
        side: string;
        metric: 'volume' | 'load';
        bar_month: string;
    };
    unit_label: string;
    has_weighted_logs: boolean;
    available_months: string[];
    worm: {
        days: number[];
        series: WormSeriesItem[];
        split_series: { side: string; label: string; total: number; data: (number | null)[] }[];
        target_pace: (number | null)[] | null;
        monthly_totals: Record<string, number>;
    };
    daily_bars: {
        month: string;
        label: string;
        days: number[];
        is_unilateral: boolean;
        both: number[];
        left: number[];
        right: number[];
    };
    heatmap: {
        range: [string, string];
        points: [string, number][];
        max: number;
    };
    kpis: {
        pbs: ExercisePbs;
        current_month_total: number;
        best_month: { month: string; label: string; total: number } | null;
        sessions_this_month: number;
        total_sessions: number;
        last_logged_date: string | null;
    };
}

const props = defineProps<{
    exercises: ExerciseOption[];
    stats: StatsPayload | null;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Stats', href: statsIndex.url() }];

const showTargetPace = ref(true);
const enabledMonths = ref<Set<string>>(new Set());

watch(
    () => props.stats?.worm.series,
    (series) => {
        if (!series) return;
        // Default: show all months
        enabledMonths.value = new Set(series.map((s) => s.month));
    },
    { immediate: true },
);

function reloadWith(patch: Record<string, string | number>) {
    if (!props.stats) return;
    router.visit(
        statsIndex.url({
            query: {
                exercise_id: patch.exercise_id ?? props.stats.exercise.id,
                side: patch.side ?? props.stats.filters.side,
                metric: patch.metric ?? props.stats.filters.metric,
                bar_month: patch.bar_month ?? props.stats.filters.bar_month,
            },
        }),
        { preserveScroll: true },
    );
}

function formatMetricValue(val: number): string {
    if (!props.stats) return String(val);
    if (isTimedType(props.stats.exercise.type)) {
        return formatDuration(val);
    }
    return props.stats.filters.metric === 'load' ? `${Math.round(val)} kg` : `${Math.round(val)} reps`;
}

function toggleMonth(monthKey: string) {
    const next = new Set(enabledMonths.value);
    if (next.has(monthKey)) {
        next.delete(monthKey);
    } else {
        next.add(monthKey);
    }
    enabledMonths.value = next;
}

function applyMonthPreset(preset: 'last' | 'best' | 'six' | 'all') {
    if (!props.stats) return;
    const series = props.stats.worm.series;
    if (preset === 'all') {
        enabledMonths.value = new Set(series.map((s) => s.month));
        return;
    }
    if (preset === 'six') {
        enabledMonths.value = new Set(series.slice(0, 6).map((s) => s.month));
        return;
    }
    if (preset === 'last') {
        enabledMonths.value = new Set(series.slice(0, 2).map((s) => s.month));
        return;
    }
    const current = series.find((s) => s.is_current)?.month;
    const best = props.stats.kpis.best_month?.month;
    const set = new Set<string>();
    if (current) set.add(current);
    if (best) set.add(best);
    enabledMonths.value = set;
}

const monthPalette = ['#10b981', '#f59e0b', '#3b82f6', '#a855f7', '#ec4899', '#06b6d4', '#84cc16', '#f97316'];

const wormOption = computed<EChartsOption>(() => {
    if (!props.stats) return {};
    const s = props.stats;
    const isTimed = isTimedType(s.exercise.type);

    const seriesList: EChartsOption['series'] = [];

    if (s.filters.side === 'split' && s.worm.split_series.length > 0) {
        s.worm.split_series.forEach((sp, idx) => {
            seriesList.push({
                name: sp.label,
                type: 'line',
                smooth: 0.2,
                showSymbol: false,
                lineStyle: { width: 3 },
                itemStyle: { color: idx === 0 ? '#10b981' : '#3b82f6' },
                data: sp.data,
            });
        });
    } else {
        s.worm.series.forEach((item, idx) => {
            if (!enabledMonths.value.has(item.month)) return;
            const color = item.is_current ? '#10b981' : monthPalette[(idx % (monthPalette.length - 1)) + 1];
            seriesList.push({
                name: `${item.label} (${formatMetricValue(item.total)})`,
                type: 'line',
                smooth: 0.2,
                showSymbol: item.is_current,
                symbolSize: 6,
                lineStyle: {
                    width: item.is_current ? 3.5 : 2,
                    type: item.is_current ? 'solid' : 'dashed',
                },
                itemStyle: { color },
                z: item.is_current ? 10 : 2,
                data: item.data,
            });
        });
    }

    if (showTargetPace.value && s.worm.target_pace) {
        seriesList.push({
            name: 'Programme Pace',
            type: 'line',
            showSymbol: false,
            lineStyle: { width: 1.5, type: 'dotted', color: '#9ca3af' },
            itemStyle: { color: '#9ca3af' },
            data: s.worm.target_pace,
        });
    }

    return {
        tooltip: {
            trigger: 'axis',
            valueFormatter: (val) => (val === null || val === undefined ? '-' : formatMetricValue(Number(val))),
        },
        legend: {
            bottom: 0,
            type: 'scroll',
        },
        grid: { top: 20, left: 52, right: 18, bottom: 48 },
        xAxis: {
            type: 'category',
            name: 'Day',
            data: s.worm.days,
            boundaryGap: false,
        },
        yAxis: {
            type: 'value',
            axisLabel: {
                formatter: (v: number) => (isTimed ? formatDuration(v) : String(v)),
            },
        },
        series: seriesList,
    };
});

const dailyBarsOption = computed<EChartsOption>(() => {
    if (!props.stats) return {};
    const bars = props.stats.daily_bars;
    const isTimed = isTimedType(props.stats.exercise.type);

    const series: EChartsOption['series'] = bars.is_unilateral
        ? [
              {
                  name: 'Left',
                  type: 'bar',
                  stack: 'total',
                  itemStyle: { color: '#10b981', borderRadius: [0, 0, 0, 0] },
                  data: bars.left,
              },
              {
                  name: 'Right',
                  type: 'bar',
                  stack: 'total',
                  itemStyle: { color: '#3b82f6', borderRadius: [4, 4, 0, 0] },
                  data: bars.right,
              },
          ]
        : [
              {
                  name: props.stats.unit_label,
                  type: 'bar',
                  itemStyle: { color: '#10b981', borderRadius: [4, 4, 0, 0] },
                  data: bars.both,
              },
          ];

    return {
        tooltip: {
            trigger: 'axis',
            valueFormatter: (val) => formatMetricValue(Number(val ?? 0)),
        },
        legend: bars.is_unilateral ? { bottom: 0 } : undefined,
        grid: { top: 18, left: 52, right: 16, bottom: bars.is_unilateral ? 42 : 28 },
        xAxis: {
            type: 'category',
            data: bars.days,
        },
        yAxis: {
            type: 'value',
            axisLabel: {
                formatter: (v: number) => (isTimed ? formatDuration(v) : String(v)),
            },
        },
        series,
    };
});

const heatmapOption = computed<EChartsOption>(() => {
    if (!props.stats) return {};
    const hm = props.stats.heatmap;
    const maxVal = Math.max(1, hm.max);

    return {
        tooltip: {
            formatter: (params: unknown) => {
                const p = params as { value?: [string, number] };
                if (!p?.value) return '';
                return `${p.value[0]}: <strong>${formatMetricValue(p.value[1])}</strong>`;
            },
        },
        visualMap: {
            min: 0,
            max: maxVal,
            show: false,
            inRange: {
                color: ['#064e3b', '#059669', '#10b981', '#34d399'],
            },
        },
        calendar: {
            top: 24,
            left: 36,
            right: 16,
            bottom: 10,
            cellSize: ['auto', 14],
            range: hm.range,
            itemStyle: { borderWidth: 2, borderColor: 'transparent' },
            yearLabel: { show: false },
        },
        series: [
            {
                type: 'heatmap',
                coordinateSystem: 'calendar',
                data: hm.points,
            },
        ],
    };
});

function shiftBarMonth(delta: number) {
    if (!props.stats) return;
    const [y, m] = props.stats.daily_bars.month.split('-').map(Number);
    const d = new Date(y, m - 1 + delta, 1);
    const next = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
    reloadWith({ bar_month: next });
}

function onHeatmapClick(params: unknown) {
    const p = params as { value?: [string, number] };
    const date = p?.value?.[0];
    if (date) {
        router.visit(historyIndex.url({ query: { date } }));
    }
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Stats" />

        <div class="mx-auto flex w-full max-w-6xl flex-col gap-5 p-4 md:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Stats</h1>
                    <p class="text-sm text-muted-foreground">
                        Track cumulative monthly curves, daily frequency, and annual consistency per exercise.
                    </p>
                </div>

                <div v-if="exercises.length > 0 && stats" class="flex flex-wrap items-center gap-2">
                    <select
                        :value="stats.exercise.id"
                        class="h-11 rounded-lg border border-input bg-background px-3 py-2 text-sm font-medium"
                        @change="reloadWith({ exercise_id: Number(($event.target as HTMLSelectElement).value), side: 'combined', metric: 'volume' })"
                    >
                        <option v-for="ex in exercises" :key="ex.id" :value="ex.id">
                            {{ ex.name }} ({{ exerciseTypeLabel(ex.type) }}){{ ex.is_archived ? ' · Archived' : '' }}
                        </option>
                    </select>
                </div>
            </div>

            <div v-if="!stats" class="rounded-xl border border-dashed border-border p-10 text-center">
                <BarChart3 class="mx-auto size-10 text-muted-foreground/60" />
                <h2 class="mt-3 text-base font-semibold">No exercises to graph yet</h2>
                <p class="mt-1 text-sm text-muted-foreground">Create an exercise in your library and log sets to see your monthly comparison graph.</p>
                <Button as-child class="mt-4 min-h-11">
                    <Link :href="exercisesIndex.url()">Open Exercise Library</Link>
                </Button>
            </div>

            <template v-else>
                <!-- Filter Controls -->
                <div class="flex flex-wrap items-center gap-2">
                    <Badge variant="secondary">{{ exerciseTypeLabel(stats.exercise.type) }}</Badge>
                    <Badge variant="outline">{{ stats.exercise.laterality === 'unilateral' ? 'Unilateral (L & R)' : 'Both Sides' }}</Badge>

                    <!-- Unilateral Side Toggle -->
                    <div
                        v-if="stats.exercise.laterality === 'unilateral'"
                        class="flex flex-wrap items-center rounded-lg border border-border bg-muted p-0.5"
                    >
                        <button
                            v-for="s in [
                                { value: 'combined', label: 'Combined' },
                                { value: 'left', label: 'Left' },
                                { value: 'right', label: 'Right' },
                                { value: 'split', label: 'L vs R' },
                            ]"
                            :key="s.value"
                            type="button"
                            class="min-h-9 rounded-md px-3 text-xs font-medium transition-colors"
                            :class="stats.filters.side === s.value ? 'bg-background text-foreground shadow-xs' : 'text-muted-foreground'"
                            @click="reloadWith({ side: s.value })"
                        >
                            {{ s.label }}
                        </button>
                    </div>

                    <!-- Metric Toggle for Weighted Reps -->
                    <div
                        v-if="stats.exercise.type === 'reps' && stats.has_weighted_logs"
                        class="flex items-center rounded-lg border border-border bg-muted p-0.5"
                    >
                        <button
                            type="button"
                            class="min-h-9 rounded-md px-3 text-xs font-medium"
                            :class="stats.filters.metric === 'volume' ? 'bg-background text-foreground shadow-xs' : 'text-muted-foreground'"
                            @click="reloadWith({ metric: 'volume' })"
                        >
                            Total Reps
                        </button>
                        <button
                            type="button"
                            class="min-h-9 rounded-md px-3 text-xs font-medium"
                            :class="stats.filters.metric === 'load' ? 'bg-background text-foreground shadow-xs' : 'text-muted-foreground'"
                            @click="reloadWith({ metric: 'load' })"
                        >
                            Volume Load (kg)
                        </button>
                    </div>
                </div>

                <!-- KPI Strip -->
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <Card>
                        <CardHeader class="pb-1">
                            <CardDescription class="flex items-center gap-1.5 text-xs">
                                <Trophy class="size-3.5 text-amber-500" />
                                Personal Best
                            </CardDescription>
                            <CardTitle class="text-base">
                                <template v-if="stats.exercise.laterality === 'unilateral'">
                                    <div class="space-y-1 text-sm">
                                        <div>
                                            <span>L: {{ stats.kpis.pbs.left?.headline_label ?? '—' }}</span>
                                            <span
                                                v-if="formatPbDate(stats.kpis.pbs.left?.headline_date)"
                                                class="ml-1.5 text-xs font-normal text-muted-foreground"
                                            >
                                                ({{ formatPbDate(stats.kpis.pbs.left?.headline_date) }})
                                            </span>
                                        </div>
                                        <div>
                                            <span>R: {{ stats.kpis.pbs.right?.headline_label ?? '—' }}</span>
                                            <span
                                                v-if="formatPbDate(stats.kpis.pbs.right?.headline_date)"
                                                class="ml-1.5 text-xs font-normal text-muted-foreground"
                                            >
                                                ({{ formatPbDate(stats.kpis.pbs.right?.headline_date) }})
                                            </span>
                                        </div>
                                    </div>
                                </template>
                                <template v-else>
                                    <div>{{ stats.kpis.pbs.both?.headline_label ?? '—' }}</div>
                                    <p
                                        v-if="formatPbDate(stats.kpis.pbs.both?.headline_date)"
                                        class="mt-0.5 text-xs font-normal text-muted-foreground"
                                    >
                                        Set {{ formatPbDate(stats.kpis.pbs.both?.headline_date) }}
                                    </p>
                                </template>
                            </CardTitle>
                        </CardHeader>
                    </Card>

                    <Card>
                        <CardHeader class="pb-1">
                            <CardDescription class="flex items-center gap-1.5 text-xs">
                                <Flame class="size-3.5 text-emerald-500" />
                                This Month
                            </CardDescription>
                            <CardTitle class="text-2xl tabular-nums">
                                {{ formatMetricValue(stats.kpis.current_month_total) }}
                            </CardTitle>
                        </CardHeader>
                    </Card>

                    <Card>
                        <CardHeader class="pb-1">
                            <CardDescription class="text-xs">Best Month Ever</CardDescription>
                            <CardTitle class="text-2xl tabular-nums">
                                {{ stats.kpis.best_month ? formatMetricValue(stats.kpis.best_month.total) : '—' }}
                            </CardTitle>
                            <p v-if="stats.kpis.best_month" class="text-xs text-muted-foreground">{{ stats.kpis.best_month.label }}</p>
                        </CardHeader>
                    </Card>

                    <Card>
                        <CardHeader class="pb-1">
                            <CardDescription class="flex items-center gap-1.5 text-xs">
                                <Calendar class="size-3.5 text-sky-500" />
                                Sessions
                            </CardDescription>
                            <CardTitle class="text-2xl tabular-nums">{{ stats.kpis.sessions_this_month }} this month</CardTitle>
                            <p class="text-xs text-muted-foreground">{{ stats.kpis.total_sessions }} all-time days</p>
                        </CardHeader>
                    </Card>
                </div>

                <!-- CHART 1: MONTHLY COMPARISON -->
                <Card>
                    <CardHeader>
                        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                            <div>
                                <CardTitle>Monthly Comparison — Cumulative Volume</CardTitle>
                                <CardDescription>
                                    Compare this month's cumulative progress day-by-day against previous months. Toggle months below to focus your view.
                                </CardDescription>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <Button size="sm" variant="outline" class="min-h-9 text-xs" @click="applyMonthPreset('last')">
                                    Current vs Last
                                </Button>
                                <Button size="sm" variant="outline" class="min-h-9 text-xs" @click="applyMonthPreset('best')">
                                    Current vs Best
                                </Button>
                                <Button size="sm" variant="outline" class="min-h-9 text-xs" @click="applyMonthPreset('six')">
                                    Last 6M
                                </Button>
                                <Button size="sm" variant="outline" class="min-h-9 text-xs" @click="applyMonthPreset('all')">
                                    All
                                </Button>
                                <Button
                                    v-if="stats.worm.target_pace"
                                    size="sm"
                                    class="min-h-9 text-xs"
                                    :variant="showTargetPace ? 'default' : 'outline'"
                                    @click="showTargetPace = !showTargetPace"
                                >
                                    Target Pace
                                </Button>
                            </div>
                        </div>

                        <!-- Individual Month Toggles -->
                        <div v-if="stats.filters.side !== 'split'" class="mt-2 flex flex-wrap gap-1.5">
                            <button
                                v-for="m in stats.worm.series"
                                :key="m.month"
                                type="button"
                                class="min-h-8 rounded-full border px-3 text-xs font-medium transition-colors"
                                :class="
                                    enabledMonths.has(m.month)
                                        ? 'border-emerald-600 bg-emerald-600/15 text-emerald-700 dark:text-emerald-300'
                                        : 'border-border text-muted-foreground opacity-65 hover:opacity-100'
                                "
                                @click="toggleMonth(m.month)"
                            >
                                {{ m.label }} · {{ formatMetricValue(m.total) }}
                            </button>
                        </div>
                    </CardHeader>
                    <CardContent>
                        <EChart :option="wormOption" height="340px" />
                    </CardContent>
                </Card>

                <!-- CHART 2: MONTHLY DAILY VOLUME BARS -->
                <Card>
                    <CardHeader>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <CardTitle>Monthly Frequency &amp; Daily Volume</CardTitle>
                                <CardDescription>Day-by-day volume for {{ stats.daily_bars.label }}</CardDescription>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <Button variant="outline" size="icon" class="min-h-10 min-w-10" @click="shiftBarMonth(-1)">
                                    <ChevronLeft class="size-4" />
                                </Button>
                                <select
                                    :value="stats.daily_bars.month"
                                    class="h-10 rounded-md border border-input bg-background px-2.5 py-1.5 text-sm"
                                    @change="reloadWith({ bar_month: ($event.target as HTMLSelectElement).value })"
                                >
                                    <option v-for="m in stats.available_months" :key="m" :value="m">{{ m }}</option>
                                </select>
                                <Button variant="outline" size="icon" class="min-h-10 min-w-10" @click="shiftBarMonth(1)">
                                    <ChevronRight class="size-4" />
                                </Button>
                            </div>
                        </div>
                    </CardHeader>
                    <CardContent>
                        <EChart :option="dailyBarsOption" height="270px" />
                    </CardContent>
                </Card>

                <!-- CHART 3: 12-MONTH CONSISTENCY HEATMAP -->
                <Card>
                    <CardHeader>
                        <CardTitle>Annual Consistency Heatmap</CardTitle>
                        <CardDescription>Click any active day to inspect or edit those sets in History.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <EChart :option="heatmapOption" height="175px" @chart-click="onHeatmapClick" />
                    </CardContent>
                </Card>
            </template>
        </div>
    </AppLayout>
</template>
