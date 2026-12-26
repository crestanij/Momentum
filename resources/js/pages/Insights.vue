<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import ProgramController from '@actions/App/Http/Controllers/ProgramController';
import { today } from '@routes/index';
import { index as insightsIndex } from '@routes/insights/index';
import { index as statsIndex } from '@routes/stats/index';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Activity,
    AlertTriangle,
    ArrowUpRight,
    BarChart3,
    CalendarX,
    CheckCircle2,
    Coffee,
    Dumbbell,
    Flame,
    Lightbulb,
    MinusCircle,
    RotateCcw,
    Scale,
    ShieldAlert,
    Sparkles,
    TrendingUp,
    Trophy,
    X,
    Zap,
} from '@lucide/vue';
import { computed, onMounted, ref } from 'vue';

interface StrengthImbalanceAlert {
    id: string;
    exercise_id: number;
    exercise_name: string;
    risk_level: 'high' | 'moderate';
    gap_pct: number;
    weaker_side: 'Left' | 'Right';
    stronger_side: 'Left' | 'Right';
    metric_label: string;
    left_label: string;
    right_label: string;
    left_bar_pct: number;
    right_bar_pct: number;
    injury_note: string;
    action_plan: string;
}

interface ProgressionAction {
    type: 'apply_progression';
    program_item_id: number;
    label: string;
    patch: Record<string, number>;
}

type InsightCategory =
    | 'imbalance_volume'
    | 'imbalance_strength'
    | 'volume_spike'
    | 'progression'
    | 'pb_readiness'
    | 'strength_velocity'
    | 'plateau'
    | 'schedule_friction'
    | 'monthly_comparison'
    | 'neglected';

interface InsightCard {
    id: string;
    category: InsightCategory;
    severity: 'danger' | 'warning' | 'positive' | 'info';
    priority?: number;
    title: string;
    detail: string;
    exercise_id?: number;
    stats_side?: string;
    action?: ProgressionAction;
}

const props = defineProps<{
    days: number;
    pulse: {
        sets_this_week: number;
        avg_weekly_sets_4w: number;
        sets_delta_pct: number | null;
        pbs_this_week: number;
        is_deload_week: boolean;
        headline: string;
    };
    summary: {
        total_sets_30d: number;
        pbs_30d: number;
        active_days_30d: number;
        program_adherence_14d: number | null;
        high_risk_imbalances: number;
    };
    strength_imbalance_alerts: StrengthImbalanceAlert[];
    insights: InsightCard[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Insights', href: insightsIndex.url() }];

type FilterGroup = 'all' | 'balance' | 'progression' | 'pb' | 'trends' | 'schedule' | 'library';
const activeGroup = ref<FilterGroup>('all');
const applyingId = ref<string | null>(null);
const dismissedIds = ref<Set<string>>(new Set());

const DISMISS_STORAGE_KEY = 'momentum.insights.dismissed.v1';

onMounted(() => {
    try {
        const raw = window.localStorage.getItem(DISMISS_STORAGE_KEY);
        if (raw) {
            const parsed = JSON.parse(raw);
            if (Array.isArray(parsed)) {
                dismissedIds.value = new Set(parsed.filter((v): v is string => typeof v === 'string'));
            }
        }
    } catch {
        // ignore storage errors
    }
});

function persistDismissed() {
    try {
        window.localStorage.setItem(DISMISS_STORAGE_KEY, JSON.stringify([...dismissedIds.value]));
    } catch {
        // ignore storage errors
    }
}

function dismissInsight(id: string) {
    const next = new Set(dismissedIds.value);
    next.add(id);
    dismissedIds.value = next;
    persistDismissed();
}

function restoreDismissed() {
    dismissedIds.value = new Set();
    persistDismissed();
}

function changeTimeframe(days: number) {
    router.visit(insightsIndex.url({ query: { days } }), { preserveScroll: true });
}

function applyProgression(item: InsightCard) {
    if (!item.action) return;
    applyingId.value = item.id;
    router.post(
        ProgramController.applyProgression.url(item.action.program_item_id),
        item.action.patch,
        {
            preserveScroll: true,
            onFinish: () => {
                applyingId.value = null;
            },
        },
    );
}

function groupForCategory(cat: InsightCategory): FilterGroup {
    switch (cat) {
        case 'imbalance_strength':
        case 'imbalance_volume':
            return 'balance';
        case 'progression':
            return 'progression';
        case 'pb_readiness':
            return 'pb';
        case 'volume_spike':
        case 'strength_velocity':
        case 'plateau':
        case 'monthly_comparison':
            return 'trends';
        case 'schedule_friction':
            return 'schedule';
        case 'neglected':
            return 'library';
    }
}

const visibleInsights = computed(() =>
    props.insights.filter((item) => !dismissedIds.value.has(item.id)),
);

const filteredInsights = computed(() => {
    if (activeGroup.value === 'all') return visibleInsights.value;
    return visibleInsights.value.filter((item) => groupForCategory(item.category) === activeGroup.value);
});

const dismissedCount = computed(() =>
    props.insights.filter((item) => dismissedIds.value.has(item.id)).length,
);

const filterTabs = computed<{ id: FilterGroup; label: string; count: number }[]>(() => {
    const counts: Record<FilterGroup, number> = {
        all: visibleInsights.value.length,
        balance: 0,
        progression: 0,
        pb: 0,
        trends: 0,
        schedule: 0,
        library: 0,
    };
    for (const item of visibleInsights.value) {
        counts[groupForCategory(item.category)]++;
    }
    return [
        { id: 'all', label: 'All', count: counts.all },
        { id: 'balance', label: 'L/R Balance', count: counts.balance },
        { id: 'progression', label: 'Progression', count: counts.progression },
        { id: 'pb', label: 'PB Radar', count: counts.pb },
        { id: 'trends', label: 'Trends & Load', count: counts.trends },
        { id: 'schedule', label: 'Schedule', count: counts.schedule },
        { id: 'library', label: 'Library', count: counts.library },
    ];
});

function categoryLabel(cat: InsightCategory): string {
    switch (cat) {
        case 'imbalance_volume':
            return 'L/R Balance · Volume';
        case 'imbalance_strength':
            return 'L/R Injury Risk · Strength';
        case 'volume_spike':
            return 'Recovery · Load Spike';
        case 'monthly_comparison':
            return 'Monthly Pace';
        case 'pb_readiness':
            return 'PB Radar';
        case 'progression':
            return 'Progression';
        case 'strength_velocity':
            return 'Momentum Gain';
        case 'plateau':
            return 'Plateau Watch';
        case 'schedule_friction':
            return 'Schedule Friction';
        case 'neglected':
            return 'Library Check';
    }
}

function categoryIcon(cat: InsightCategory) {
    switch (cat) {
        case 'imbalance_volume':
            return Scale;
        case 'imbalance_strength':
            return ShieldAlert;
        case 'volume_spike':
            return Zap;
        case 'monthly_comparison':
            return TrendingUp;
        case 'pb_readiness':
            return Trophy;
        case 'progression':
            return Flame;
        case 'strength_velocity':
            return ArrowUpRight;
        case 'plateau':
            return MinusCircle;
        case 'schedule_friction':
            return CalendarX;
        case 'neglected':
            return AlertTriangle;
    }
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Training Insights" />

        <div class="mx-auto flex w-full max-w-5xl flex-col gap-5 p-4 md:p-6">
            <!-- Header + Timeframe Toggle -->
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Training Insights</h1>
                    <p class="text-sm text-muted-foreground">
                        Injury-risk symmetry checks, PB readiness, load trends, and actionable programme progressions.
                    </p>
                </div>

                <div class="flex items-center rounded-lg border border-border bg-muted p-0.5 self-start sm:self-auto">
                    <button
                        v-for="d in [14, 30, 90]"
                        :key="d"
                        type="button"
                        class="min-h-9 rounded-md px-3 text-xs font-semibold transition-colors"
                        :class="days === d ? 'bg-background text-foreground shadow-xs' : 'text-muted-foreground hover:text-foreground'"
                        @click="changeTimeframe(d)"
                    >
                        {{ d }}d
                    </button>
                </div>
            </div>

            <!-- HIGH-VISIBILITY INJURY-RISK SPOTLIGHT: LEFT VS RIGHT STRENGTH IMBALANCE -->
            <section
                v-if="strength_imbalance_alerts.length > 0"
                aria-label="Left vs Right Strength Imbalance Injury Risk Alerts"
                class="rounded-2xl border-2 p-4 shadow-sm md:p-5"
                :class="
                    summary.high_risk_imbalances > 0
                        ? 'border-red-500/80 bg-red-500/10 dark:bg-red-950/35'
                        : 'border-amber-500/70 bg-amber-500/10 dark:bg-amber-950/30'
                "
            >
                <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                    <div class="flex items-start gap-3">
                        <div
                            class="mt-0.5 flex size-10 shrink-0 items-center justify-center rounded-xl"
                            :class="
                                summary.high_risk_imbalances > 0
                                    ? 'bg-red-600 text-white shadow-sm'
                                    : 'bg-amber-500 text-neutral-950 shadow-sm'
                            "
                        >
                            <ShieldAlert class="size-5" />
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2
                                    class="text-base font-bold tracking-tight md:text-lg"
                                    :class="
                                        summary.high_risk_imbalances > 0
                                            ? 'text-red-700 dark:text-red-300'
                                            : 'text-amber-800 dark:text-amber-200'
                                    "
                                >
                                    {{
                                        summary.high_risk_imbalances > 0
                                            ? 'Injury Risk Alert: Significant Left vs Right Strength Imbalance'
                                            : 'Strength Asymmetry Detected: Left vs Right Balance Check'
                                    }}
                                </h2>
                                <Badge
                                    :class="
                                        summary.high_risk_imbalances > 0
                                            ? 'bg-red-600 text-white'
                                            : 'bg-amber-500 text-neutral-950'
                                    "
                                >
                                    {{ strength_imbalance_alerts.length }}
                                    {{ strength_imbalance_alerts.length === 1 ? 'exercise' : 'exercises' }}
                                </Badge>
                            </div>
                            <p class="mt-1 text-xs text-foreground/80 sm:text-sm">
                                Large unilateral strength gaps increase compensatory loading and joint/tendon injury risk. Prioritize closing these gaps before adding heavier weight.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="mt-4 grid gap-3 md:grid-cols-2">
                    <div
                        v-for="alert in strength_imbalance_alerts"
                        :key="alert.id"
                        class="flex flex-col justify-between gap-3 rounded-xl border bg-background/95 p-4 shadow-xs"
                        :class="
                            alert.risk_level === 'high'
                                ? 'border-red-500/60'
                                : 'border-amber-500/50'
                        "
                    >
                        <div class="space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <h3 class="text-base font-bold leading-snug">{{ alert.exercise_name }}</h3>
                                    <p class="text-xs text-muted-foreground">
                                        {{ alert.weaker_side }} side is
                                        <strong
                                            :class="
                                                alert.risk_level === 'high'
                                                    ? 'text-red-600 dark:text-red-400'
                                                    : 'text-amber-700 dark:text-amber-300'
                                            "
                                        >
                                            {{ alert.gap_pct }}% weaker
                                        </strong>
                                        ({{ alert.metric_label }}, last {{ days }}d)
                                    </p>
                                </div>
                                <Badge
                                    :class="
                                        alert.risk_level === 'high'
                                            ? 'bg-red-600 text-white'
                                            : 'bg-amber-500 text-neutral-950'
                                    "
                                >
                                    {{ alert.risk_level === 'high' ? 'High Risk' : 'Moderate' }} · -{{ alert.gap_pct }}%
                                </Badge>
                            </div>

                            <!-- Visual Left vs Right Strength Bars -->
                            <div class="space-y-2 rounded-lg bg-muted/60 p-3">
                                <div class="space-y-1">
                                    <div class="flex items-center justify-between text-xs font-medium">
                                        <span class="flex items-center gap-1.5">
                                            Left
                                            <span
                                                v-if="alert.weaker_side === 'Left'"
                                                class="rounded bg-red-500/15 px-1.5 py-0.5 text-[10px] font-bold uppercase text-red-700 dark:text-red-300"
                                            >
                                                Weaker
                                            </span>
                                        </span>
                                        <span class="tabular-nums font-semibold">{{ alert.left_label }}</span>
                                    </div>
                                    <div class="h-2.5 w-full overflow-hidden rounded-full bg-background">
                                        <div
                                            class="h-full rounded-full transition-all"
                                            :class="
                                                alert.weaker_side === 'Left'
                                                    ? alert.risk_level === 'high'
                                                        ? 'bg-red-500'
                                                        : 'bg-amber-500'
                                                    : 'bg-emerald-500'
                                            "
                                            :style="{ width: `${alert.left_bar_pct}%` }"
                                        />
                                    </div>
                                </div>

                                <div class="space-y-1">
                                    <div class="flex items-center justify-between text-xs font-medium">
                                        <span class="flex items-center gap-1.5">
                                            Right
                                            <span
                                                v-if="alert.weaker_side === 'Right'"
                                                class="rounded bg-red-500/15 px-1.5 py-0.5 text-[10px] font-bold uppercase text-red-700 dark:text-red-300"
                                            >
                                                Weaker
                                            </span>
                                        </span>
                                        <span class="tabular-nums font-semibold">{{ alert.right_label }}</span>
                                    </div>
                                    <div class="h-2.5 w-full overflow-hidden rounded-full bg-background">
                                        <div
                                            class="h-full rounded-full transition-all"
                                            :class="
                                                alert.weaker_side === 'Right'
                                                    ? alert.risk_level === 'high'
                                                        ? 'bg-red-500'
                                                        : 'bg-amber-500'
                                                    : 'bg-emerald-500'
                                            "
                                            :style="{ width: `${alert.right_bar_pct}%` }"
                                        />
                                    </div>
                                </div>
                            </div>

                            <p class="text-xs leading-relaxed text-muted-foreground">
                                <strong class="text-foreground">How to fix:</strong> {{ alert.action_plan }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                            <Button variant="outline" size="sm" as-child class="min-h-9">
                                <Link :href="statsIndex.url({ query: { exercise_id: alert.exercise_id, side: 'split' } })">
                                    <BarChart3 class="mr-1.5 size-3.5" />
                                    Compare L vs R in Stats
                                </Link>
                            </Button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Weekly Training Pulse -->
            <Card class="border-border/80 bg-card/70">
                <CardContent class="flex flex-col gap-2 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-3">
                        <div
                            class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-lg"
                            :class="
                                pulse.is_deload_week
                                    ? 'bg-sky-500/15 text-sky-600 dark:text-sky-400'
                                    : 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'
                            "
                        >
                            <Coffee v-if="pulse.is_deload_week" class="size-4" />
                            <Activity v-else class="size-4" />
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                                    This Week's Pulse
                                </span>
                                <Badge v-if="pulse.is_deload_week" class="bg-sky-600 text-[10px] text-white">
                                    Deload Week
                                </Badge>
                            </div>
                            <p class="mt-0.5 text-sm font-medium text-foreground">{{ pulse.headline }}</p>
                        </div>
                    </div>
                    <Button as-child variant="outline" size="sm" class="min-h-9 shrink-0">
                        <Link :href="today.url()">Open Today</Link>
                    </Button>
                </CardContent>
            </Card>

            <!-- Summary KPIs -->
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <Card>
                    <CardHeader class="pb-1">
                        <CardDescription class="text-xs">Sets Logged ({{ days }}d)</CardDescription>
                        <CardTitle class="text-2xl tabular-nums">{{ summary.total_sets_30d }}</CardTitle>
                    </CardHeader>
                </Card>
                <Card>
                    <CardHeader class="pb-1">
                        <CardDescription class="text-xs">Personal Bests ({{ days }}d)</CardDescription>
                        <CardTitle class="text-2xl tabular-nums text-amber-600 dark:text-amber-400">{{ summary.pbs_30d }}</CardTitle>
                    </CardHeader>
                </Card>
                <Card>
                    <CardHeader class="pb-1">
                        <CardDescription class="text-xs">Active Days ({{ days }}d)</CardDescription>
                        <CardTitle class="text-2xl tabular-nums">{{ summary.active_days_30d }}</CardTitle>
                    </CardHeader>
                </Card>
                <Card>
                    <CardHeader class="pb-1">
                        <CardDescription class="text-xs">Programme Adherence (14d)</CardDescription>
                        <CardTitle class="text-2xl tabular-nums">
                            {{ summary.program_adherence_14d !== null ? `${summary.program_adherence_14d}%` : '—' }}
                        </CardTitle>
                    </CardHeader>
                </Card>
            </div>

            <!-- Category Filter Tabs + Dismissed Restore -->
            <div v-if="insights.length > 0" class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-1.5">
                    <button
                        v-for="tab in filterTabs"
                        :key="tab.id"
                        type="button"
                        class="min-h-9 rounded-full border px-3 text-xs font-medium transition-colors"
                        :class="
                            activeGroup === tab.id
                                ? 'border-emerald-600 bg-emerald-600 text-white'
                                : 'border-border bg-background text-muted-foreground hover:text-foreground'
                        "
                        @click="activeGroup = tab.id"
                    >
                        {{ tab.label }}
                        <span class="ml-1 opacity-80">({{ tab.count }})</span>
                    </button>
                </div>

                <Button
                    v-if="dismissedCount > 0"
                    variant="ghost"
                    size="sm"
                    class="min-h-9 text-xs text-muted-foreground"
                    @click="restoreDismissed"
                >
                    <RotateCcw class="mr-1.5 size-3.5" />
                    Restore {{ dismissedCount }} dismissed
                </Button>
            </div>

            <!-- Insights Feed -->
            <div v-if="insights.length === 0" class="rounded-xl border border-dashed border-border p-10 text-center">
                <Lightbulb class="mx-auto size-10 text-muted-foreground/60" />
                <h2 class="mt-3 text-base font-semibold">Keep logging to unlock insights</h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    As you log sets across days and sides, Momentum will highlight Left/Right strength symmetry, PB readiness, load spikes, and progression nudges here.
                </p>
                <Button as-child class="mt-4 min-h-11">
                    <Link :href="today.url()">
                        <Sparkles class="mr-2 size-4" />
                        Go to Today
                    </Link>
                </Button>
            </div>

            <div v-else-if="filteredInsights.length === 0" class="rounded-xl border border-dashed border-border p-8 text-center">
                <CheckCircle2 class="mx-auto size-9 text-emerald-500" />
                <h2 class="mt-2 text-base font-semibold">All clear in this category</h2>
                <p class="mt-1 text-sm text-muted-foreground">No active insights match this filter right now.</p>
            </div>

            <div v-else class="grid gap-3 md:grid-cols-2">
                <Card
                    v-for="item in filteredInsights"
                    :key="item.id"
                    :class="
                        item.severity === 'danger'
                            ? 'border-red-500/60 bg-red-500/8'
                            : item.severity === 'warning'
                              ? 'border-amber-500/50 bg-amber-500/5'
                              : item.severity === 'positive'
                                ? 'border-emerald-500/40 bg-emerald-500/5'
                                : ''
                    "
                >
                    <CardHeader class="pb-2">
                        <div class="flex items-center justify-between gap-2">
                            <Badge
                                :variant="item.severity === 'info' ? 'secondary' : 'default'"
                                :class="
                                    item.severity === 'danger'
                                        ? 'bg-red-600 text-white'
                                        : item.severity === 'warning'
                                          ? 'bg-amber-500 text-neutral-950'
                                          : item.severity === 'positive'
                                            ? 'bg-emerald-600 text-white'
                                            : ''
                                "
                            >
                                <component :is="categoryIcon(item.category)" class="mr-1 size-3" />
                                {{ categoryLabel(item.category) }}
                            </Badge>
                            <button
                                v-if="item.category !== 'imbalance_strength'"
                                type="button"
                                class="rounded-md p-1 text-muted-foreground/70 transition-colors hover:bg-muted hover:text-foreground"
                                title="Dismiss insight"
                                @click="dismissInsight(item.id)"
                            >
                                <X class="size-3.5" />
                            </button>
                        </div>
                        <CardTitle class="mt-2 text-base">{{ item.title }}</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <p class="text-sm text-muted-foreground">{{ item.detail }}</p>
                        <div class="flex flex-wrap items-center gap-2">
                            <Button
                                v-if="item.action && item.action.type === 'apply_progression'"
                                size="sm"
                                class="min-h-10 bg-emerald-600 text-white hover:bg-emerald-700"
                                :disabled="applyingId === item.id"
                                @click="applyProgression(item)"
                            >
                                <Dumbbell class="mr-1.5 size-3.5" />
                                {{ item.action.label }}
                            </Button>

                            <Button v-if="item.exercise_id" variant="outline" size="sm" as-child class="min-h-10">
                                <Link
                                    :href="
                                        statsIndex.url({
                                            query: {
                                                exercise_id: item.exercise_id,
                                                ...(item.stats_side ? { side: item.stats_side } : {}),
                                            },
                                        })
                                    "
                                >
                                    <BarChart3 class="mr-1.5 size-3.5" />
                                    Inspect in Stats
                                </Link>
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
