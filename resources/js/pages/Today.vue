<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { exerciseTypeLabel, formatDuration, formatPbDate, formatWeight, isTimedType, shiftIsoDate } from '@/lib/momentum';
import type { BreadcrumbItem, ExerciseSummary, LoggedSet, Side } from '@/types';
import ExerciseController from '@actions/App/Http/Controllers/ExerciseController';
import ProgramController from '@actions/App/Http/Controllers/ProgramController';
import WorkoutLogController from '@actions/App/Http/Controllers/WorkoutLogController';
import { today } from '@routes/index';
import { show as timerShow } from '@routes/timer/index';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Calendar,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    Coffee,
    Dumbbell,
    Flame,
    History,
    Minus,
    Play,
    Plus,
    Repeat,
    Search,
    Sparkles,
    Timer as TimerIcon,
    Trash2,
    Trophy,
} from '@lucide/vue';
import { computed, reactive, ref, watch } from 'vue';

interface ScheduledItem {
    id: number;
    program_id: number;
    program_name: string;
    schedule_mode: 'fixed' | 'flexible';
    weekly_target_sessions: number | null;
    weekly_sessions_completed: number;
    missed_day_label: string | null;
    exercise: ExerciseSummary;
    target_sets: number;
    target_reps: number | null;
    target_duration_seconds: number | null;
    target_weight_kg: number;
    pbs: ExerciseSummary['pbs'];
    logged_sets: LoggedSet[];
}

interface DeloadInfo {
    is_deload_week: boolean;
    week_start_date: string;
    notes: string | null;
}

interface ExtraLogGroup {
    exercise: ExerciseSummary;
    pbs: ExerciseSummary['pbs'];
    logged_sets: LoggedSet[];
}

interface FreeExercise extends ExerciseSummary {
    logged_today: LoggedSet[];
}

const props = defineProps<{
    date: string;
    dateLabel: string;
    dayName: string;
    mode: 'program' | 'free';
    deload: DeloadInfo;
    scheduledItems: ScheduledItem[];
    missedItemsThisWeek: ScheduledItem[];
    extraLogsToday: ExtraLogGroup[];
    exercises: FreeExercise[];
    recentExerciseIds: number[];
    hasActivePrograms: boolean;
}>();

const showCatchUp = ref(false);
const togglingDeload = ref(false);

function toggleDeloadWeek() {
    togglingDeload.value = true;
    router.post(
        ProgramController.toggleDeload.url(),
        { week_start_date: props.deload.week_start_date },
        {
            preserveScroll: true,
            onFinish: () => {
                togglingDeload.value = false;
            },
        },
    );
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Today', href: today.url() }];

const activeMode = ref<'program' | 'free'>(props.mode);
watch(
    () => props.mode,
    (nextMode) => {
        activeMode.value = nextMode;
    },
);
const searchQuery = ref('');
const typeFilter = ref<'all' | 'reps' | 'timed_hold' | 'stretch'>('all');
const submittingKey = ref<string | null>(null);

// Per-card input drafts keyed by `item-{id}` or `free-{exerciseId}`
const drafts = reactive<Record<string, { reps: number; weight: number; side: Side }>>({});

function getDraft(key: string, defaultReps: number, defaultWeight: number, laterality: 'bilateral' | 'unilateral') {
    if (!drafts[key]) {
        drafts[key] = {
            reps: defaultReps > 0 ? defaultReps : 10,
            weight: Number(defaultWeight ?? 0),
            side: laterality === 'unilateral' ? 'left' : 'both',
        };
    }
    return drafts[key];
}

function shiftDate(days: number) {
    const nextDate = shiftIsoDate(props.date, days);
    router.visit(today.url({ query: { date: nextDate, mode: activeMode.value } }), {
        preserveScroll: true,
    });
}

function goToday() {
    router.visit(today.url({ query: { mode: activeMode.value } }), { preserveScroll: true });
}

interface PendingLogPayload {
    key: string;
    exercise: ExerciseSummary;
    programItemId: number | null;
    side: Side;
    reps: number;
    weightKg: number;
}

interface PendingDeletePayload {
    id: number;
    exerciseName: string;
    summary: string;
}

const pendingLog = ref<PendingLogPayload | null>(null);
const pendingDelete = ref<PendingDeletePayload | null>(null);
const deletingSet = ref(false);

function logRepsSet(
    key: string,
    exercise: ExerciseSummary,
    programItemId: number | null,
    defaultReps: number,
    defaultWeight: number,
) {
    const draft = getDraft(key, defaultReps, defaultWeight, exercise.laterality);
    pendingLog.value = {
        key,
        exercise,
        programItemId,
        side: exercise.laterality === 'unilateral' ? draft.side : 'both',
        reps: Math.max(1, Math.round(draft.reps)),
        weightKg: Math.max(0, Number(draft.weight) || 0),
    };
}

function confirmLogRepsSet() {
    if (!pendingLog.value) return;
    const payload = pendingLog.value;
    submittingKey.value = payload.key;
    router.post(
        WorkoutLogController.store.url(),
        {
            exercise_id: payload.exercise.id,
            program_item_id: payload.programItemId,
            logged_for_date: props.date,
            side: payload.side,
            reps: payload.reps,
            weight_kg: payload.weightKg,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                pendingLog.value = null;
            },
            onFinish: () => {
                submittingKey.value = null;
            },
        },
    );
}

function requestDeleteSet(exercise: ExerciseSummary, set: LoggedSet) {
    const metric = isTimedType(exercise.type) ? formatDuration(set.duration_seconds) : `${set.reps} reps`;
    const sideLabel = set.side !== 'both' ? ` (${set.side === 'left' ? 'Left' : 'Right'})` : '';
    pendingDelete.value = {
        id: set.id,
        exerciseName: exercise.name,
        summary: `Set ${set.set_number}${sideLabel}: ${metric} · ${formatWeight(set.weight_kg)}`,
    };
}

function confirmDeleteSet() {
    if (!pendingDelete.value) return;
    deletingSet.value = true;
    router.delete(WorkoutLogController.destroy.url(pendingDelete.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            pendingDelete.value = null;
        },
        onFinish: () => {
            deletingSet.value = false;
        },
    });
}

function timerUrl(exerciseId: number, side: Side, programItemId?: number | null) {
    return timerShow.url(exerciseId, {
        query: {
            side,
            date: props.date,
            ...(programItemId ? { program_item_id: programItemId } : {}),
            return_to: today.url({ query: { date: props.date, mode: activeMode.value } }),
        },
    });
}

function countSetsForSide(sets: LoggedSet[], side: Side): number {
    return sets.filter((s) => s.side === side).length;
}

const filteredFreeExercises = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    const list = props.exercises.filter((ex) => {
        if (typeFilter.value !== 'all' && ex.type !== typeFilter.value) return false;
        if (q && !ex.name.toLowerCase().includes(q)) return false;
        return true;
    });

    // Pin recently logged exercises to top when not searching
    if (!q && typeFilter.value === 'all') {
        const recentOrder = new Map(props.recentExerciseIds.map((id, idx) => [id, idx]));
        return [...list].sort((a, b) => {
            const ra = recentOrder.has(a.id) ? recentOrder.get(a.id)! : 999;
            const rb = recentOrder.has(b.id) ? recentOrder.get(b.id)! : 999;
            if (ra !== rb) return ra - rb;
            return a.name.localeCompare(b.name);
        });
    }

    return list;
});

const totalCompletedToday = computed(() => {
    let count = 0;
    for (const item of props.scheduledItems) {
        if (item.exercise.laterality === 'unilateral') {
            if (
                countSetsForSide(item.logged_sets, 'left') >= item.target_sets &&
                countSetsForSide(item.logged_sets, 'right') >= item.target_sets
            ) {
                count++;
            }
        } else if (item.logged_sets.length >= item.target_sets) {
            count++;
        }
    }
    return count;
});
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="dateLabel" />

        <div class="mx-auto flex w-full max-w-5xl flex-col gap-5 p-4 md:p-6">
            <!-- Header + Date & Mode Switcher -->
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h1 class="text-2xl font-bold tracking-tight">{{ dateLabel }}</h1>
                        <Badge
                            variant="outline"
                            class="border-emerald-500/30 bg-emerald-500/12 font-medium text-emerald-700 dark:text-emerald-300"
                        >
                            {{ dayName }}
                        </Badge>
                    </div>
                    <p class="mt-0.5 text-sm text-muted-foreground">
                        <template v-if="scheduledItems.length > 0">
                            {{ totalCompletedToday }} of {{ scheduledItems.length }} programmed exercises completed
                        </template>
                        <template v-else>
                            No programmed exercises for {{ dayName }} — log freely anytime
                        </template>
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <!-- Date Navigation -->
                    <div class="flex items-center rounded-lg border border-border bg-card p-0.5">
                        <Button variant="ghost" size="icon" class="min-h-10 min-w-10" @click="shiftDate(-1)" title="Previous day">
                            <ChevronLeft class="size-4" />
                        </Button>
                        <Button variant="ghost" size="sm" class="min-h-10 px-3 text-xs font-medium" @click="goToday">
                            <Calendar class="mr-1.5 size-3.5" />
                            Today
                        </Button>
                        <Button variant="ghost" size="icon" class="min-h-10 min-w-10" @click="shiftDate(1)" title="Next day">
                            <ChevronRight class="size-4" />
                        </Button>
                    </div>

                    <!-- Program | Free Log Segmented Switcher -->
                    <div class="grid grid-cols-2 rounded-lg border border-border bg-muted p-1">
                        <button
                            type="button"
                            class="min-h-10 rounded-md px-3.5 text-sm font-medium transition-all"
                            :class="
                                activeMode === 'program'
                                    ? 'bg-background text-foreground shadow-xs'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                            @click="activeMode = 'program'"
                        >
                            Today's Program
                        </button>
                        <button
                            type="button"
                            class="min-h-10 rounded-md px-3.5 text-sm font-medium transition-all"
                            :class="
                                activeMode === 'free'
                                    ? 'bg-background text-foreground shadow-xs'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                            @click="activeMode = 'free'"
                        >
                            Free Log
                        </button>
                    </div>
                </div>
            </div>

            <!-- Deload Week Active Banner -->
            <div
                v-if="deload.is_deload_week"
                class="flex flex-col gap-2 rounded-xl border border-sky-500/40 bg-sky-500/10 p-3.5 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="flex items-center gap-2.5">
                    <Coffee class="size-4 shrink-0 text-sky-600 dark:text-sky-400" />
                    <div class="text-xs sm:text-sm">
                        <span class="font-semibold text-sky-800 dark:text-sky-200">Deload / Recovery Week</span>
                        <span class="ml-1.5 text-muted-foreground">
                            — Take it easy. Your weekly streak and programme adherence are protected this week.
                        </span>
                    </div>
                </div>
                <Button
                    variant="outline"
                    size="sm"
                    class="min-h-9 shrink-0 text-xs"
                    :disabled="togglingDeload"
                    @click="toggleDeloadWeek"
                >
                    End Deload
                </Button>
            </div>

            <!-- MODE 1: TODAY'S PROGRAM -->
            <template v-if="activeMode === 'program'">
                <div v-if="exercises.length === 0" class="rounded-xl border border-dashed border-border p-8 text-center">
                    <Dumbbell class="mx-auto size-10 text-muted-foreground/60" />
                    <h2 class="mt-3 text-lg font-semibold">Build your Exercise Library first</h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Add your strength reps, timed holds, and stretches, then schedule them in a Programme.
                    </p>
                    <div class="mt-4 flex flex-wrap justify-center gap-3">
                        <Button as-child class="min-h-11">
                            <Link :href="ExerciseController.index.url()">Open Exercise Library</Link>
                        </Button>
                    </div>
                </div>

                <div v-else-if="scheduledItems.length === 0" class="rounded-xl border border-dashed border-border bg-card/50 p-6 text-center">
                    <Sparkles class="mx-auto size-9 text-emerald-500" />
                    <h2 class="mt-3 text-lg font-semibold">
                        {{ hasActivePrograms ? `Rest / Unscheduled Day (${dayName})` : 'No active programme yet' }}
                    </h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Switch to Free Log to record any exercise today, or configure your weekly schedule in Programmes.
                    </p>
                    <div class="mt-4 flex flex-wrap justify-center gap-3">
                        <Button class="min-h-11" @click="activeMode = 'free'">Open Free Log</Button>
                        <Button variant="outline" as-child class="min-h-11">
                            <Link :href="ProgramController.index.url()">Manage Programmes</Link>
                        </Button>
                    </div>
                </div>

                <div v-else class="grid gap-4">
                    <Card
                        v-for="item in scheduledItems"
                        :key="item.id"
                        class="overflow-hidden rounded-2xl border-border/70 bg-card/85 shadow-sm backdrop-blur-sm transition-all hover:border-emerald-500/35 hover:shadow-md"
                    >
                        <CardHeader class="pb-3">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <CardTitle class="text-lg">{{ item.exercise.name }}</CardTitle>
                                        <Badge variant="secondary">{{ exerciseTypeLabel(item.exercise.type) }}</Badge>
                                        <Badge v-if="item.exercise.laterality === 'unilateral'" variant="outline">
                                            Left &amp; Right
                                        </Badge>
                                        <Badge
                                            v-if="item.schedule_mode === 'flexible'"
                                            variant="outline"
                                            :class="
                                                item.weekly_sessions_completed >= (item.weekly_target_sessions ?? 1)
                                                    ? 'border-emerald-500/40 bg-emerald-500/12 text-emerald-700 dark:text-emerald-300'
                                                    : 'border-sky-500/40 bg-sky-500/10 text-sky-700 dark:text-sky-300'
                                            "
                                        >
                                            <Repeat class="mr-1 size-3" />
                                            {{ item.weekly_sessions_completed }}/{{ item.weekly_target_sessions }} this week
                                        </Badge>
                                    </div>
                                    <CardDescription class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs">
                                        <span class="font-medium text-foreground/80">{{ item.program_name }}</span>
                                        <span>
                                            Target:
                                            <strong class="text-foreground">
                                                {{ item.target_sets }} ×
                                                <template v-if="isTimedType(item.exercise.type)">
                                                    {{ formatDuration(item.target_duration_seconds) }}
                                                </template>
                                                <template v-else>
                                                    {{ item.target_reps }} reps
                                                </template>
                                            </strong>
                                            · {{ formatWeight(item.target_weight_kg) }}
                                        </span>
                                    </CardDescription>
                                </div>

                                <!-- PB Badge(s) -->
                                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                    <template v-if="item.exercise.laterality === 'unilateral'">
                                        <span
                                            v-if="item.pbs?.left?.headline_label"
                                            class="inline-flex items-center gap-1 rounded-full bg-amber-500/12 px-2.5 py-1 font-medium text-amber-700 dark:text-amber-300"
                                        >
                                            <Trophy class="size-3" /> L PB: {{ item.pbs.left.headline_label }}
                                            <span v-if="formatPbDate(item.pbs.left.headline_date)" class="opacity-75">
                                                · {{ formatPbDate(item.pbs.left.headline_date) }}
                                            </span>
                                        </span>
                                        <span
                                            v-if="item.pbs?.right?.headline_label"
                                            class="inline-flex items-center gap-1 rounded-full bg-amber-500/12 px-2.5 py-1 font-medium text-amber-700 dark:text-amber-300"
                                        >
                                            <Trophy class="size-3" /> R PB: {{ item.pbs.right.headline_label }}
                                            <span v-if="formatPbDate(item.pbs.right.headline_date)" class="opacity-75">
                                                · {{ formatPbDate(item.pbs.right.headline_date) }}
                                            </span>
                                        </span>
                                    </template>
                                    <span
                                        v-else-if="item.pbs?.both?.headline_label"
                                        class="inline-flex items-center gap-1 rounded-full bg-amber-500/12 px-2.5 py-1 font-medium text-amber-700 dark:text-amber-300"
                                    >
                                        <Trophy class="size-3" /> PB: {{ item.pbs.both.headline_label }}
                                        <span v-if="formatPbDate(item.pbs.both.headline_date)" class="opacity-75">
                                            · {{ formatPbDate(item.pbs.both.headline_date) }}
                                        </span>
                                    </span>
                                </div>
                            </div>

                            <!-- Progress Indicator -->
                            <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                                <template v-if="item.exercise.laterality === 'unilateral'">
                                    <Badge
                                        :variant="countSetsForSide(item.logged_sets, 'left') >= item.target_sets ? 'default' : 'outline'"
                                        :class="
                                            countSetsForSide(item.logged_sets, 'left') >= item.target_sets
                                                ? 'bg-emerald-600 text-white'
                                                : ''
                                        "
                                    >
                                        Left {{ countSetsForSide(item.logged_sets, 'left') }} / {{ item.target_sets }}
                                    </Badge>
                                    <Badge
                                        :variant="countSetsForSide(item.logged_sets, 'right') >= item.target_sets ? 'default' : 'outline'"
                                        :class="
                                            countSetsForSide(item.logged_sets, 'right') >= item.target_sets
                                                ? 'bg-emerald-600 text-white'
                                                : ''
                                        "
                                    >
                                        Right {{ countSetsForSide(item.logged_sets, 'right') }} / {{ item.target_sets }}
                                    </Badge>
                                </template>
                                <Badge
                                    v-else
                                    :variant="item.logged_sets.length >= item.target_sets ? 'default' : 'outline'"
                                    :class="item.logged_sets.length >= item.target_sets ? 'bg-emerald-600 text-white' : ''"
                                >
                                    {{ item.logged_sets.length }} / {{ item.target_sets }} sets
                                </Badge>
                            </div>
                        </CardHeader>

                        <CardContent class="space-y-4">
                            <!-- Logged Sets Today Pills -->
                            <div v-if="item.logged_sets.length > 0" class="flex flex-wrap gap-2">
                                <div
                                    v-for="set in item.logged_sets"
                                    :key="set.id"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-border bg-muted/50 px-2.5 py-1 text-xs font-medium"
                                >
                                    <span v-if="set.side !== 'both'" class="uppercase text-muted-foreground">
                                        {{ set.side === 'left' ? 'L' : 'R' }}
                                    </span>
                                    <span>S{{ set.set_number }}:</span>
                                    <span class="font-semibold tabular-nums">
                                        <template v-if="isTimedType(item.exercise.type)">
                                            {{ formatDuration(set.duration_seconds) }}
                                        </template>
                                        <template v-else>
                                            {{ set.reps }} reps
                                        </template>
                                    </span>
                                    <span class="text-muted-foreground">· {{ formatWeight(set.weight_kg) }}</span>
                                    <Trophy v-if="set.is_pb" class="size-3.5 text-amber-500" title="Personal Best" />
                                    <button
                                        type="button"
                                        class="ml-1 rounded p-0.5 text-muted-foreground hover:bg-destructive/15 hover:text-destructive"
                                        @click="requestDeleteSet(item.exercise, set)"
                                        title="Remove set"
                                    >
                                        <Trash2 class="size-3" />
                                    </button>
                                </div>
                            </div>

                            <!-- TIMED HOLD / STRETCH: Launch Timer GUI -->
                            <div v-if="isTimedType(item.exercise.type)" class="flex flex-wrap gap-2">
                                <template v-if="item.exercise.laterality === 'unilateral'">
                                    <Button as-child class="min-h-11 flex-1 bg-emerald-600 text-white hover:bg-emerald-700">
                                        <Link :href="timerUrl(item.exercise.id, 'left', item.id)">
                                            <TimerIcon class="mr-2 size-4" />
                                            Start Left Timer
                                        </Link>
                                    </Button>
                                    <Button as-child class="min-h-11 flex-1 bg-emerald-600 text-white hover:bg-emerald-700">
                                        <Link :href="timerUrl(item.exercise.id, 'right', item.id)">
                                            <TimerIcon class="mr-2 size-4" />
                                            Start Right Timer
                                        </Link>
                                    </Button>
                                </template>
                                <Button v-else as-child class="min-h-11 w-full bg-emerald-600 text-white hover:bg-emerald-700 sm:w-auto">
                                    <Link :href="timerUrl(item.exercise.id, 'both', item.id)">
                                        <Play class="mr-2 size-4" />
                                        Open Timer
                                    </Link>
                                </Button>
                            </div>

                            <!-- REPS: Per-Set Weight & Reps Override Quick Logger -->
                            <div v-else class="flex flex-col gap-3 rounded-lg border border-border/70 bg-muted/30 p-3">
                                <div v-if="item.exercise.laterality === 'unilateral'" class="flex items-center gap-2">
                                    <span class="text-xs font-medium text-muted-foreground">Side:</span>
                                    <div class="grid grid-cols-2 gap-1.5">
                                        <Button
                                            type="button"
                                            size="sm"
                                            class="min-h-10 px-4"
                                            :variant="
                                                getDraft(`item-${item.id}`, item.target_reps ?? 10, item.target_weight_kg, item.exercise.laterality)
                                                    .side === 'left'
                                                    ? 'default'
                                                    : 'outline'
                                            "
                                            @click="
                                                getDraft(`item-${item.id}`, item.target_reps ?? 10, item.target_weight_kg, item.exercise.laterality).side =
                                                    'left'
                                            "
                                        >
                                            Left
                                        </Button>
                                        <Button
                                            type="button"
                                            size="sm"
                                            class="min-h-10 px-4"
                                            :variant="
                                                getDraft(`item-${item.id}`, item.target_reps ?? 10, item.target_weight_kg, item.exercise.laterality)
                                                    .side === 'right'
                                                    ? 'default'
                                                    : 'outline'
                                            "
                                            @click="
                                                getDraft(`item-${item.id}`, item.target_reps ?? 10, item.target_weight_kg, item.exercise.laterality).side =
                                                    'right'
                                            "
                                        >
                                            Right
                                        </Button>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3 sm:items-end">
                                    <!-- Reps Input -->
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-muted-foreground">Reps</label>
                                        <div class="flex items-center gap-1.5">
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="icon"
                                                class="min-h-11 min-w-11 shrink-0"
                                                @click="
                                                    getDraft(`item-${item.id}`, item.target_reps ?? 10, item.target_weight_kg, item.exercise.laterality).reps =
                                                        Math.max(
                                                            1,
                                                            getDraft(`item-${item.id}`, item.target_reps ?? 10, item.target_weight_kg, item.exercise.laterality)
                                                                .reps - 1,
                                                        )
                                                "
                                            >
                                                <Minus class="size-4" />
                                            </Button>
                                            <Input
                                                v-model.number="
                                                    getDraft(`item-${item.id}`, item.target_reps ?? 10, item.target_weight_kg, item.exercise.laterality).reps
                                                "
                                                type="number"
                                                min="1"
                                                class="min-h-11 text-center font-semibold tabular-nums"
                                            />
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="icon"
                                                class="min-h-11 min-w-11 shrink-0"
                                                @click="
                                                    getDraft(`item-${item.id}`, item.target_reps ?? 10, item.target_weight_kg, item.exercise.laterality).reps++
                                                "
                                            >
                                                <Plus class="size-4" />
                                            </Button>
                                        </div>
                                    </div>

                                    <!-- Weight Input -->
                                    <div>
                                        <div class="mb-1 flex items-center justify-between">
                                            <label class="text-xs font-medium text-muted-foreground">Weight (kg)</label>
                                            <button
                                                type="button"
                                                class="text-[11px] font-medium text-muted-foreground underline hover:text-foreground"
                                                @click="
                                                    getDraft(`item-${item.id}`, item.target_reps ?? 10, item.target_weight_kg, item.exercise.laterality).weight = 0
                                                "
                                            >
                                                BW (0kg)
                                            </button>
                                        </div>
                                        <div class="flex items-center gap-1.5">
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="icon"
                                                class="min-h-11 min-w-11 shrink-0"
                                                @click="
                                                    getDraft(`item-${item.id}`, item.target_reps ?? 10, item.target_weight_kg, item.exercise.laterality).weight =
                                                        Math.max(
                                                            0,
                                                            Number(
                                                                (
                                                                    getDraft(
                                                                        `item-${item.id}`,
                                                                        item.target_reps ?? 10,
                                                                        item.target_weight_kg,
                                                                        item.exercise.laterality,
                                                                    ).weight - 2.5
                                                                ).toFixed(2),
                                                            ),
                                                        )
                                                "
                                            >
                                                <Minus class="size-4" />
                                            </Button>
                                            <Input
                                                v-model.number="
                                                    getDraft(`item-${item.id}`, item.target_reps ?? 10, item.target_weight_kg, item.exercise.laterality)
                                                        .weight
                                                "
                                                type="number"
                                                min="0"
                                                step="0.5"
                                                class="min-h-11 text-center font-semibold tabular-nums"
                                            />
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="icon"
                                                class="min-h-11 min-w-11 shrink-0"
                                                @click="
                                                    getDraft(`item-${item.id}`, item.target_reps ?? 10, item.target_weight_kg, item.exercise.laterality).weight =
                                                        Number(
                                                            (
                                                                getDraft(
                                                                    `item-${item.id}`,
                                                                    item.target_reps ?? 10,
                                                                    item.target_weight_kg,
                                                                    item.exercise.laterality,
                                                                ).weight + 2.5
                                                            ).toFixed(2),
                                                        )
                                                "
                                            >
                                                <Plus class="size-4" />
                                            </Button>
                                        </div>
                                    </div>

                                    <!-- Log Set Button -->
                                    <Button
                                        type="button"
                                        class="min-h-11 w-full bg-emerald-600 text-white hover:bg-emerald-700"
                                        :disabled="submittingKey === `item-${item.id}`"
                                        @click="
                                            logRepsSet(
                                                `item-${item.id}`,
                                                item.exercise,
                                                item.id,
                                                item.target_reps ?? 10,
                                                item.target_weight_kg,
                                            )
                                        "
                                    >
                                        <Flame class="mr-2 size-4" />
                                        Log Set
                                    </Button>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Quick Add Extra Exercise CTA -->
                    <div class="flex items-center justify-between rounded-xl border border-dashed border-border p-4">
                        <div>
                            <p class="text-sm font-medium">Want to log an unscheduled exercise too?</p>
                            <p class="text-xs text-muted-foreground">Jump to Free Log for any exercise in your library.</p>
                        </div>
                        <Button variant="outline" class="min-h-11" @click="activeMode = 'free'">
                            <Plus class="mr-1.5 size-4" />
                            Log Extra Exercise
                        </Button>
                    </div>
                </div>

                <!-- Catch Up Missed Sessions From Earlier This Week -->
                <div v-if="missedItemsThisWeek.length > 0" class="space-y-3 pt-1">
                    <button
                        type="button"
                        class="flex w-full items-center justify-between rounded-xl border border-amber-500/35 bg-amber-500/8 px-4 py-3 text-left transition-colors hover:bg-amber-500/12"
                        @click="showCatchUp = !showCatchUp"
                    >
                        <div class="flex items-center gap-2.5">
                            <History class="size-4 shrink-0 text-amber-600 dark:text-amber-400" />
                            <div>
                                <p class="text-sm font-semibold">
                                    Catch up missed sessions ({{ missedItemsThisWeek.length }})
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    Scheduled earlier this week with no sets logged — log them today to stay on track.
                                </p>
                            </div>
                        </div>
                        <ChevronDown
                            class="size-4 shrink-0 text-muted-foreground transition-transform"
                            :class="showCatchUp ? 'rotate-180' : ''"
                        />
                    </button>

                    <div v-if="showCatchUp" class="grid gap-3">
                        <Card
                            v-for="item in missedItemsThisWeek"
                            :key="`missed-${item.id}`"
                            class="border-amber-500/30 bg-card/85"
                        >
                            <CardHeader class="pb-3">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <CardTitle class="text-base">{{ item.exercise.name }}</CardTitle>
                                            <Badge variant="outline" class="border-amber-500/40 bg-amber-500/10 text-amber-700 dark:text-amber-300">
                                                Missed {{ item.missed_day_label }}
                                            </Badge>
                                            <Badge variant="secondary">{{ exerciseTypeLabel(item.exercise.type) }}</Badge>
                                        </div>
                                        <CardDescription class="mt-1 text-xs">
                                            {{ item.program_name }} · Target:
                                            <strong class="text-foreground">
                                                {{ item.target_sets }} ×
                                                {{ isTimedType(item.exercise.type) ? formatDuration(item.target_duration_seconds) : `${item.target_reps} reps` }}
                                            </strong>
                                            · {{ formatWeight(item.target_weight_kg) }}
                                        </CardDescription>
                                    </div>
                                    <div v-if="item.logged_sets.length > 0" class="flex flex-wrap gap-1.5">
                                        <Badge
                                            v-for="set in item.logged_sets"
                                            :key="set.id"
                                            variant="secondary"
                                            class="gap-1 text-xs"
                                        >
                                            <span v-if="set.side !== 'both'">{{ set.side === 'left' ? 'L' : 'R' }}</span>
                                            {{ isTimedType(item.exercise.type) ? formatDuration(set.duration_seconds) : `${set.reps}r` }}
                                            <Trophy v-if="set.is_pb" class="size-3 text-amber-500" />
                                        </Badge>
                                    </div>
                                </div>
                            </CardHeader>
                            <CardContent>
                                <div v-if="isTimedType(item.exercise.type)" class="flex flex-wrap gap-2">
                                    <template v-if="item.exercise.laterality === 'unilateral'">
                                        <Button as-child size="sm" class="min-h-10 bg-emerald-600 text-white hover:bg-emerald-700">
                                            <Link :href="timerUrl(item.exercise.id, 'left', item.id)">
                                                <TimerIcon class="mr-1.5 size-4" />
                                                Timer · Left
                                            </Link>
                                        </Button>
                                        <Button as-child size="sm" class="min-h-10 bg-emerald-600 text-white hover:bg-emerald-700">
                                            <Link :href="timerUrl(item.exercise.id, 'right', item.id)">
                                                <TimerIcon class="mr-1.5 size-4" />
                                                Timer · Right
                                            </Link>
                                        </Button>
                                    </template>
                                    <Button v-else as-child size="sm" class="min-h-10 bg-emerald-600 text-white hover:bg-emerald-700">
                                        <Link :href="timerUrl(item.exercise.id, 'both', item.id)">
                                            <Play class="mr-1.5 size-4" />
                                            Start Timer
                                        </Link>
                                    </Button>
                                </div>
                                <div v-else class="flex flex-wrap items-center gap-2">
                                    <div v-if="item.exercise.laterality === 'unilateral'" class="flex gap-1">
                                        <Button
                                            type="button"
                                            size="sm"
                                            class="min-h-10"
                                            :variant="getDraft(`missed-${item.id}`, item.target_reps ?? 10, item.target_weight_kg, item.exercise.laterality).side === 'left' ? 'default' : 'outline'"
                                            @click="getDraft(`missed-${item.id}`, item.target_reps ?? 10, item.target_weight_kg, item.exercise.laterality).side = 'left'"
                                        >
                                            Left
                                        </Button>
                                        <Button
                                            type="button"
                                            size="sm"
                                            class="min-h-10"
                                            :variant="getDraft(`missed-${item.id}`, item.target_reps ?? 10, item.target_weight_kg, item.exercise.laterality).side === 'right' ? 'default' : 'outline'"
                                            @click="getDraft(`missed-${item.id}`, item.target_reps ?? 10, item.target_weight_kg, item.exercise.laterality).side = 'right'"
                                        >
                                            Right
                                        </Button>
                                    </div>
                                    <Input
                                        v-model.number="getDraft(`missed-${item.id}`, item.target_reps ?? 10, item.target_weight_kg, item.exercise.laterality).reps"
                                        type="number"
                                        min="1"
                                        class="min-h-10 w-20 text-center tabular-nums"
                                        aria-label="Reps"
                                    />
                                    <span class="text-xs text-muted-foreground">reps @</span>
                                    <Input
                                        v-model.number="getDraft(`missed-${item.id}`, item.target_reps ?? 10, item.target_weight_kg, item.exercise.laterality).weight"
                                        type="number"
                                        min="0"
                                        step="0.5"
                                        class="min-h-10 w-24 text-center tabular-nums"
                                        aria-label="Weight kg"
                                    />
                                    <span class="text-xs text-muted-foreground">kg</span>
                                    <Button
                                        type="button"
                                        size="sm"
                                        class="min-h-10 bg-emerald-600 text-white hover:bg-emerald-700"
                                        :disabled="submittingKey === `missed-${item.id}`"
                                        @click="logRepsSet(`missed-${item.id}`, item.exercise, item.id, item.target_reps ?? 10, item.target_weight_kg)"
                                    >
                                        <Flame class="mr-1.5 size-4" />
                                        Log Catch-Up Set
                                    </Button>
                                </div>
                            </CardContent>
                        </Card>
                    </div>
                </div>

                <!-- Extra Unscheduled Logs Done Today -->
                <div v-if="extraLogsToday.length > 0" class="space-y-3 pt-2">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-muted-foreground">Extra Free Logs Today</h2>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <Card v-for="group in extraLogsToday" :key="group.exercise.id">
                            <CardHeader class="pb-2">
                                <CardTitle class="text-base">{{ group.exercise.name }}</CardTitle>
                            </CardHeader>
                            <CardContent class="flex flex-wrap gap-2">
                                <div
                                    v-for="set in group.logged_sets"
                                    :key="set.id"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-border bg-muted/50 px-2.5 py-1 text-xs font-medium"
                                >
                                    <span v-if="set.side !== 'both'" class="uppercase text-muted-foreground">
                                        {{ set.side === 'left' ? 'L' : 'R' }}
                                    </span>
                                    <span>
                                        {{ isTimedType(group.exercise.type) ? formatDuration(set.duration_seconds) : `${set.reps} reps` }}
                                    </span>
                                    <span class="text-muted-foreground">· {{ formatWeight(set.weight_kg) }}</span>
                                    <Trophy v-if="set.is_pb" class="size-3.5 text-amber-500" />
                                    <button
                                        type="button"
                                        class="ml-1 text-muted-foreground hover:text-destructive"
                                        @click="requestDeleteSet(group.exercise, set)"
                                    >
                                        <Trash2 class="size-3" />
                                    </button>
                                </div>
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </template>

            <!-- MODE 2: FREE LOG -->
            <template v-else>
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <div class="relative flex-1">
                        <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input v-model="searchQuery" placeholder="Search exercises..." class="min-h-11 pl-9" />
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <Button
                            v-for="opt in [
                                { value: 'all', label: 'All' },
                                { value: 'reps', label: 'Reps' },
                                { value: 'timed_hold', label: 'Timed Hold' },
                                { value: 'stretch', label: 'Stretch' },
                            ] as const"
                            :key="opt.value"
                            size="sm"
                            class="min-h-10"
                            :variant="typeFilter === opt.value ? 'default' : 'outline'"
                            @click="typeFilter = opt.value"
                        >
                            {{ opt.label }}
                        </Button>
                    </div>
                </div>

                <div v-if="filteredFreeExercises.length === 0" class="rounded-xl border border-dashed border-border p-8 text-center">
                    <p class="text-sm text-muted-foreground">No matching exercises found.</p>
                    <Button as-child variant="outline" class="mt-3 min-h-11">
                        <Link :href="ExerciseController.index.url()">Create Exercise</Link>
                    </Button>
                </div>

                <div v-else class="grid gap-4">
                    <Card v-for="ex in filteredFreeExercises" :key="ex.id">
                        <CardHeader class="pb-3">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <CardTitle class="text-base">{{ ex.name }}</CardTitle>
                                        <Badge variant="secondary">{{ exerciseTypeLabel(ex.type) }}</Badge>
                                        <Badge v-if="ex.laterality === 'unilateral'" variant="outline">Left &amp; Right</Badge>
                                        <Badge v-if="isTimedType(ex.type) && ex.target_duration_seconds" variant="outline">
                                            Target: {{ formatDuration(ex.target_duration_seconds) }}
                                        </Badge>
                                        <Badge v-if="recentExerciseIds.includes(ex.id)" variant="outline" class="border-emerald-500/40 text-emerald-600 dark:text-emerald-400">
                                            Recent
                                        </Badge>
                                    </div>
                                </div>
                                <div class="flex flex-wrap gap-1.5 text-xs">
                                    <template v-if="ex.laterality === 'unilateral'">
                                        <span
                                            v-if="ex.pbs?.left?.headline_label"
                                            class="inline-flex items-center gap-1 rounded-full bg-amber-500/12 px-2.5 py-1 font-medium text-amber-700 dark:text-amber-300"
                                        >
                                            <Trophy class="size-3" /> L: {{ ex.pbs.left.headline_label }}
                                            <span v-if="formatPbDate(ex.pbs.left.headline_date)" class="opacity-75">
                                                · {{ formatPbDate(ex.pbs.left.headline_date) }}
                                            </span>
                                        </span>
                                        <span
                                            v-if="ex.pbs?.right?.headline_label"
                                            class="inline-flex items-center gap-1 rounded-full bg-amber-500/12 px-2.5 py-1 font-medium text-amber-700 dark:text-amber-300"
                                        >
                                            <Trophy class="size-3" /> R: {{ ex.pbs.right.headline_label }}
                                            <span v-if="formatPbDate(ex.pbs.right.headline_date)" class="opacity-75">
                                                · {{ formatPbDate(ex.pbs.right.headline_date) }}
                                            </span>
                                        </span>
                                    </template>
                                    <span
                                        v-else-if="ex.pbs?.both?.headline_label"
                                        class="inline-flex items-center gap-1 rounded-full bg-amber-500/12 px-2.5 py-1 font-medium text-amber-700 dark:text-amber-300"
                                    >
                                        <Trophy class="size-3" /> PB: {{ ex.pbs.both.headline_label }}
                                        <span v-if="formatPbDate(ex.pbs.both.headline_date)" class="opacity-75">
                                            · {{ formatPbDate(ex.pbs.both.headline_date) }}
                                        </span>
                                    </span>
                                </div>
                            </div>
                        </CardHeader>
                        <CardContent class="space-y-3">
                            <div v-if="ex.logged_today.length > 0" class="flex flex-wrap gap-2">
                                <div
                                    v-for="set in ex.logged_today"
                                    :key="set.id"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-border bg-muted/50 px-2.5 py-1 text-xs font-medium"
                                >
                                    <span v-if="set.side !== 'both'" class="uppercase text-muted-foreground">
                                        {{ set.side === 'left' ? 'L' : 'R' }}
                                    </span>
                                    <span>S{{ set.set_number }}:</span>
                                    <span class="font-semibold">
                                        {{ isTimedType(ex.type) ? formatDuration(set.duration_seconds) : `${set.reps} reps` }}
                                    </span>
                                    <span class="text-muted-foreground">· {{ formatWeight(set.weight_kg) }}</span>
                                    <Trophy v-if="set.is_pb" class="size-3.5 text-amber-500" />
                                    <button type="button" class="ml-1 text-muted-foreground hover:text-destructive" @click="requestDeleteSet(ex, set)">
                                        <Trash2 class="size-3" />
                                    </button>
                                </div>
                            </div>

                            <div v-if="isTimedType(ex.type)" class="flex flex-wrap gap-2">
                                <template v-if="ex.laterality === 'unilateral'">
                                    <Button as-child class="min-h-11 flex-1 bg-emerald-600 text-white hover:bg-emerald-700">
                                        <Link :href="timerUrl(ex.id, 'left')">
                                            <TimerIcon class="mr-2 size-4" />
                                            Timer · Left
                                        </Link>
                                    </Button>
                                    <Button as-child class="min-h-11 flex-1 bg-emerald-600 text-white hover:bg-emerald-700">
                                        <Link :href="timerUrl(ex.id, 'right')">
                                            <TimerIcon class="mr-2 size-4" />
                                            Timer · Right
                                        </Link>
                                    </Button>
                                </template>
                                <Button v-else as-child class="min-h-11 w-full bg-emerald-600 text-white hover:bg-emerald-700 sm:w-auto">
                                    <Link :href="timerUrl(ex.id, 'both')">
                                        <Play class="mr-2 size-4" />
                                        Open Timer
                                    </Link>
                                </Button>
                            </div>

                            <div v-else class="flex flex-col gap-3 rounded-lg border border-border/70 bg-muted/30 p-3">
                                <div v-if="ex.laterality === 'unilateral'" class="flex items-center gap-2">
                                    <span class="text-xs font-medium text-muted-foreground">Side:</span>
                                    <div class="grid grid-cols-2 gap-1.5">
                                        <Button
                                            type="button"
                                            size="sm"
                                            class="min-h-10 px-4"
                                            :variant="getDraft(`free-${ex.id}`, 10, ex.default_weight_kg, ex.laterality).side === 'left' ? 'default' : 'outline'"
                                            @click="getDraft(`free-${ex.id}`, 10, ex.default_weight_kg, ex.laterality).side = 'left'"
                                        >
                                            Left
                                        </Button>
                                        <Button
                                            type="button"
                                            size="sm"
                                            class="min-h-10 px-4"
                                            :variant="getDraft(`free-${ex.id}`, 10, ex.default_weight_kg, ex.laterality).side === 'right' ? 'default' : 'outline'"
                                            @click="getDraft(`free-${ex.id}`, 10, ex.default_weight_kg, ex.laterality).side = 'right'"
                                        >
                                            Right
                                        </Button>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3 sm:items-end">
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-muted-foreground">Reps</label>
                                        <Input
                                            v-model.number="getDraft(`free-${ex.id}`, 10, ex.default_weight_kg, ex.laterality).reps"
                                            type="number"
                                            min="1"
                                            class="min-h-11 text-center font-semibold tabular-nums"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-muted-foreground">Weight (kg)</label>
                                        <Input
                                            v-model.number="getDraft(`free-${ex.id}`, 10, ex.default_weight_kg, ex.laterality).weight"
                                            type="number"
                                            min="0"
                                            step="0.5"
                                            class="min-h-11 text-center font-semibold tabular-nums"
                                        />
                                    </div>
                                    <Button
                                        type="button"
                                        class="min-h-11 w-full bg-emerald-600 text-white hover:bg-emerald-700"
                                        :disabled="submittingKey === `free-${ex.id}`"
                                        @click="logRepsSet(`free-${ex.id}`, ex, null, 10, ex.default_weight_kg)"
                                    >
                                        <Plus class="mr-1.5 size-4" />
                                        Log Set
                                    </Button>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </template>
        </div>

        <!-- Pre-Save Set Confirmation Dialog -->
        <Dialog :open="pendingLog !== null" @update:open="if (!$event) pendingLog = null;">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Confirm Set</DialogTitle>
                    <DialogDescription v-if="pendingLog">
                        Log <strong>{{ pendingLog.reps }} reps</strong> · <strong>{{ formatWeight(pendingLog.weightKg) }}</strong>
                        for <strong>{{ pendingLog.exercise.name }}</strong>
                        <template v-if="pendingLog.side !== 'both'">
                            (<span class="capitalize">{{ pendingLog.side }}</span> side)
                        </template>?
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button type="button" variant="outline" @click="pendingLog = null">Cancel</Button>
                    <Button
                        type="button"
                        class="bg-emerald-600 text-white hover:bg-emerald-700"
                        :disabled="submittingKey !== null"
                        @click="confirmLogRepsSet"
                    >
                        Confirm &amp; Log Set
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Delete Set Confirmation Dialog -->
        <Dialog :open="pendingDelete !== null" @update:open="if (!$event) pendingDelete = null;">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Delete logged set?</DialogTitle>
                    <DialogDescription v-if="pendingDelete">
                        Remove <strong>{{ pendingDelete.summary }}</strong> from <strong>{{ pendingDelete.exerciseName }}</strong>?
                        Personal bests will be recalculated automatically.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button type="button" variant="outline" @click="pendingDelete = null">Cancel</Button>
                    <Button type="button" variant="destructive" :disabled="deletingSet" @click="confirmDeleteSet">
                        {{ deletingSet ? 'Deleting...' : 'Delete Set' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
