<script setup lang="ts">
import ThemeBackdrop from '@/components/ThemeBackdrop.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useAppearance } from '@/composables/useAppearance';
import { exerciseTypeLabel, formatDuration, formatPbDate, formatWeight, weightKey } from '@/lib/momentum';
import type { ExercisePbs, ExerciseSummary, Side } from '@/types';
import WorkoutLogController from '@actions/App/Http/Controllers/WorkoutLogController';
import { Head, router } from '@inertiajs/vue3';
import { ArrowLeft, Check, Flame, Minus, Plus, RotateCcw, Sparkles, Square, Trophy, Volume2, VolumeX, Zap } from '@lucide/vue';
import { computed, onBeforeUnmount, ref } from 'vue';

interface ProgramItemContext {
    id: number;
    program_name: string;
    target_sets: number;
    target_duration_seconds: number | null;
    target_weight_kg: number;
}

interface TodaySet {
    id: number;
    side: Side;
    set_number: number;
    duration_seconds: number | null;
    weight_kg: number;
    is_pb: boolean;
}

const props = defineProps<{
    exercise: ExerciseSummary;
    programItem: ProgramItemContext | null;
    initialSide: Side;
    date: string;
    pbs: ExercisePbs;
    loggedToday: TodaySet[];
    returnTo: string;
}>();

useAppearance();

type TimerPhase = 'idle' | 'prep' | 'running' | 'stopped';

const side = ref<Side>(props.initialSide);
const weightKg = ref<number>(props.programItem ? props.programItem.target_weight_kg : props.exercise.default_weight_kg);
const prepEnabled = ref(true);
const soundEnabled = ref(true);
const phase = ref<TimerPhase>('idle');
const prepSecondsLeft = ref(3);
const elapsedMs = ref(0);
const adjustedSeconds = ref(0);
const pbCelebrated = ref(false);
const wakeLockActive = ref(false);
const saving = ref(false);
const confirmExit = ref(false);

let rafId: number | null = null;
let prepIntervalId: number | null = null;
let runStartedAt = 0;
let wakeLockSentinel: { release: () => Promise<void> } | null = null;
let audioCtx: AudioContext | null = null;

const targetSeconds = computed(() => props.programItem?.target_duration_seconds ?? props.exercise.target_duration_seconds ?? 0);

const activeSideSetsToday = computed(() => props.loggedToday.filter((s) => s.side === side.value));
const currentSetNumber = computed(() => activeSideSetsToday.value.length + 1);

// Independent side PB matched at the active set weight (with overall side PB shown for context)
const activePbSeconds = computed(() => {
    const key = weightKey(weightKg.value);
    const sideSummary = props.pbs?.[side.value];
    return sideSummary?.per_weight_pbs?.[key]?.value ?? 0;
});

const activePbDate = computed(() => {
    const key = weightKey(weightKg.value);
    const sideSummary = props.pbs?.[side.value];
    return formatPbDate(sideSummary?.per_weight_pbs?.[key]?.date ?? sideSummary?.overall_duration_pb?.date);
});

const overallSidePbSeconds = computed(() => props.pbs?.[side.value]?.overall_duration_pb?.duration_seconds ?? 0);

const elapsedWholeSeconds = computed(() => Math.floor(elapsedMs.value / 1000));
const formattedClock = computed(() => {
    const totalTenths = Math.floor(elapsedMs.value / 100);
    const tenths = totalTenths % 10;
    const totalSec = Math.floor(totalTenths / 10);
    const mins = Math.floor(totalSec / 60);
    const secs = totalSec % 60;
    return `${mins}:${secs.toString().padStart(2, '0')}.${tenths}`;
});

// 20-second PB countdown logic
const secondsToPb = computed(() => {
    if (activePbSeconds.value <= 0) return null;
    return activePbSeconds.value - elapsedWholeSeconds.value;
});

const inPbCountdown = computed(() => {
    if (phase.value !== 'running' || secondsToPb.value === null) return false;
    return secondsToPb.value > 0 && secondsToPb.value <= 20;
});

const surpassedPb = computed(() => {
    if (activePbSeconds.value <= 0) return false;
    return elapsedWholeSeconds.value >= activePbSeconds.value;
});

const overPbSeconds = computed(() => {
    if (!surpassedPb.value || activePbSeconds.value <= 0) return 0;
    return Math.max(0, elapsedWholeSeconds.value - activePbSeconds.value);
});

const targetHit = computed(() => targetSeconds.value > 0 && elapsedWholeSeconds.value >= targetSeconds.value);

// SVG Dual-Ring Geometry
const outerRadius = 132;
const outerCircumference = 2 * Math.PI * outerRadius;
const innerRadius = 112;
const innerCircumference = 2 * Math.PI * innerRadius;

const outerProgress = computed(() => {
    if (targetSeconds.value <= 0) {
        return Math.min(1, (elapsedMs.value % 60000) / 60000);
    }
    return Math.min(1, elapsedMs.value / (targetSeconds.value * 1000));
});

const innerProgress = computed(() => {
    if (activePbSeconds.value <= 0) return 0;
    return Math.min(1, elapsedMs.value / (activePbSeconds.value * 1000));
});

const willBeNewPb = computed(() => adjustedSeconds.value > 0 && adjustedSeconds.value > activePbSeconds.value);

function playTone(freq: number, durationMs: number, delayMs = 0) {
    if (!soundEnabled.value || typeof window === 'undefined') return;
    try {
        const Ctx = window.AudioContext || (window as unknown as { webkitAudioContext: typeof AudioContext }).webkitAudioContext;
        if (!Ctx) return;
        if (!audioCtx) audioCtx = new Ctx();
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.type = 'sine';
        osc.frequency.value = freq;
        const start = audioCtx.currentTime + delayMs / 1000;
        gain.gain.setValueAtTime(0.08, start);
        gain.gain.exponentialRampToValueAtTime(0.001, start + durationMs / 1000);
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.start(start);
        osc.stop(start + durationMs / 1000);
    } catch {
        // Ignore blocked audio context
    }
}

async function acquireWakeLock() {
    try {
        const nav = navigator as Navigator & {
            wakeLock?: { request: (type: 'screen') => Promise<{ release: () => Promise<void> }> };
        };
        if (nav.wakeLock) {
            wakeLockSentinel = await nav.wakeLock.request('screen');
            wakeLockActive.value = true;
        }
    } catch {
        wakeLockActive.value = false;
    }
}

async function releaseWakeLock() {
    try {
        await wakeLockSentinel?.release();
    } catch {
        // Ignore
    }
    wakeLockSentinel = null;
    wakeLockActive.value = false;
}

function clearTimers() {
    if (prepIntervalId !== null) {
        window.clearInterval(prepIntervalId);
        prepIntervalId = null;
    }
    if (rafId !== null) {
        window.cancelAnimationFrame(rafId);
        rafId = null;
    }
}

function startTimer() {
    clearTimers();
    elapsedMs.value = 0;
    adjustedSeconds.value = 0;
    pbCelebrated.value = false;
    void acquireWakeLock();

    if (prepEnabled.value) {
        phase.value = 'prep';
        prepSecondsLeft.value = 3;
        playTone(520, 90);
        prepIntervalId = window.setInterval(() => {
            prepSecondsLeft.value -= 1;
            if (prepSecondsLeft.value > 0) {
                playTone(520, 90);
            } else {
                if (prepIntervalId !== null) {
                    window.clearInterval(prepIntervalId);
                    prepIntervalId = null;
                }
                beginRunning();
            }
        }, 1000);
    } else {
        beginRunning();
    }
}

function beginRunning() {
    phase.value = 'running';
    runStartedAt = performance.now();
    playTone(880, 140);

    const tick = () => {
        if (phase.value !== 'running') return;
        elapsedMs.value = performance.now() - runStartedAt;

        if (!pbCelebrated.value && activePbSeconds.value > 0 && elapsedMs.value >= activePbSeconds.value * 1000) {
            pbCelebrated.value = true;
            if ('vibrate' in navigator) {
                navigator.vibrate([120, 60, 200]);
            }
            playTone(784, 120, 0);
            playTone(1046, 220, 130);
        }

        rafId = window.requestAnimationFrame(tick);
    };

    rafId = window.requestAnimationFrame(tick);
}

function stopTimer() {
    clearTimers();
    void releaseWakeLock();

    if (phase.value === 'prep') {
        phase.value = 'idle';
        elapsedMs.value = 0;
        return;
    }

    const rawSeconds = Math.floor(elapsedMs.value / 1000);
    // Automatically subtract 1s reaction offset on Stop (minimum 1s if any time elapsed)
    adjustedSeconds.value = rawSeconds > 1 ? rawSeconds - 1 : Math.max(1, rawSeconds);
    phase.value = 'stopped';
}

function resetTimer() {
    clearTimers();
    void releaseWakeLock();
    phase.value = 'idle';
    elapsedMs.value = 0;
    adjustedSeconds.value = 0;
    pbCelebrated.value = false;
}

const pendingSaveSwitch = ref<boolean | null>(null);

function requestSaveSet(switchToOtherSide: boolean) {
    if (adjustedSeconds.value < 1) return;
    pendingSaveSwitch.value = switchToOtherSide;
}

function confirmSaveSet() {
    if (pendingSaveSwitch.value === null || adjustedSeconds.value < 1) return;
    const switchToOtherSide = pendingSaveSwitch.value;
    pendingSaveSwitch.value = null;
    saving.value = true;
    const savedSide = side.value;

    router.post(
        WorkoutLogController.store.url(),
        {
            exercise_id: props.exercise.id,
            program_item_id: props.programItem?.id ?? null,
            logged_for_date: props.date,
            side: props.exercise.laterality === 'unilateral' ? savedSide : 'both',
            duration_seconds: adjustedSeconds.value,
            weight_kg: Math.max(0, Number(weightKg.value) || 0),
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                if (switchToOtherSide && props.exercise.laterality === 'unilateral') {
                    side.value = savedSide === 'left' ? 'right' : 'left';
                }
                resetTimer();
            },
            onFinish: () => {
                saving.value = false;
            },
        },
    );
}

function handleExit() {
    if ((phase.value === 'running' || phase.value === 'prep') && !confirmExit.value) {
        confirmExit.value = true;
        return;
    }
    clearTimers();
    void releaseWakeLock();
    router.visit(props.returnTo);
}

onBeforeUnmount(() => {
    clearTimers();
    void releaseWakeLock();
});
</script>

<template>
    <div class="relative flex min-h-dvh flex-col justify-between overflow-hidden bg-background px-4 py-4 text-foreground sm:px-6 sm:py-6">
        <Head :title="`Timer · ${exercise.name}`" />

        <!-- Subtle ambient celebration / Theme backdrop -->
        <ThemeBackdrop />
        <div
            v-if="pbCelebrated && phase === 'running'"
            class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_center,rgba(245,158,11,0.22),transparent_65%)] animate-pulse"
        />

        <!-- Top Bar -->
        <header class="relative z-10 mx-auto flex w-full max-w-2xl items-center justify-between gap-2">
            <Button
                type="button"
                variant="ghost"
                class="min-h-11 gap-2 text-muted-foreground hover:text-foreground"
                @click="handleExit"
            >
                <ArrowLeft class="size-5" />
                <span>{{ confirmExit ? 'Tap again to exit' : 'Exit' }}</span>
            </Button>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    class="inline-flex min-h-10 items-center gap-1.5 rounded-full border border-border bg-card px-3 text-xs font-medium text-muted-foreground transition-colors"
                    :class="prepEnabled ? 'border-emerald-500/40 text-emerald-600 dark:text-emerald-300' : ''"
                    @click="prepEnabled = !prepEnabled"
                    :disabled="phase === 'running' || phase === 'prep'"
                >
                    <Zap class="size-3.5" />
                    {{ prepEnabled ? '3s Lead-in ON' : 'Lead-in OFF' }}
                </button>
                <button
                    type="button"
                    class="inline-flex min-h-10 min-w-10 items-center justify-center rounded-full border border-border bg-card text-muted-foreground transition-colors"
                    @click="soundEnabled = !soundEnabled"
                    title="Toggle timer sound"
                >
                    <Volume2 v-if="soundEnabled" class="size-4 text-emerald-500 dark:text-emerald-400" />
                    <VolumeX v-else class="size-4 text-muted-foreground" />
                </button>
            </div>
        </header>

        <!-- Main Center Focus Area -->
        <main class="relative z-10 mx-auto flex w-full max-w-2xl flex-1 flex-col items-center justify-center gap-5 py-4">
            <!-- Exercise Title & Set / Side Pills -->
            <div class="text-center">
                <div class="flex flex-wrap items-center justify-center gap-2">
                    <Badge variant="secondary">{{ exerciseTypeLabel(exercise.type) }}</Badge>
                    <Badge class="bg-emerald-500/15 text-emerald-700 dark:text-emerald-300">
                        Set {{ currentSetNumber }}{{ programItem ? ` of ${programItem.target_sets}` : '' }}
                    </Badge>
                    <Badge v-if="wakeLockActive" class="bg-sky-500/15 text-sky-700 dark:text-sky-300">Screen Awake</Badge>
                </div>

                <h1 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">{{ exercise.name }}</h1>
                <p v-if="programItem" class="mt-0.5 text-xs text-muted-foreground">{{ programItem.program_name }}</p>
            </div>

            <!-- Unilateral Side Switcher -->
            <div v-if="exercise.laterality === 'unilateral'" class="grid grid-cols-2 gap-2 rounded-xl border border-border bg-card p-1">
                <button
                    type="button"
                    :disabled="phase === 'running' || phase === 'prep'"
                    class="min-h-11 rounded-lg px-6 text-sm font-semibold transition-all disabled:opacity-60"
                    :class="side === 'left' ? 'bg-emerald-600 text-white shadow' : 'text-muted-foreground hover:text-foreground'"
                    @click="side = 'left'"
                >
                    LEFT SIDE
                </button>
                <button
                    type="button"
                    :disabled="phase === 'running' || phase === 'prep'"
                    class="min-h-11 rounded-lg px-6 text-sm font-semibold transition-all disabled:opacity-60"
                    :class="side === 'right' ? 'bg-emerald-600 text-white shadow' : 'text-muted-foreground hover:text-foreground'"
                    @click="side = 'right'"
                >
                    RIGHT SIDE
                </button>
            </div>

            <!-- Target & PB Context Cards -->
            <div class="grid w-full max-w-md grid-cols-2 gap-3">
                <div
                    class="rounded-xl border p-3 text-center transition-colors"
                    :class="targetHit ? 'border-emerald-500/60 bg-emerald-500/15' : 'border-border bg-card/85'"
                >
                    <p class="text-[11px] font-medium uppercase tracking-wider text-muted-foreground">
                        {{ programItem?.target_duration_seconds ? 'Program Target' : 'Target Duration' }}
                    </p>
                    <p class="mt-1 text-xl font-bold tabular-nums">
                        {{ targetSeconds > 0 ? formatDuration(targetSeconds) : 'Free Hold' }}
                    </p>
                    <p class="mt-0.5 text-xs text-muted-foreground">Load: {{ formatWeight(weightKg) }}</p>
                </div>

                <div
                    class="rounded-xl border p-3 text-center transition-colors"
                    :class="
                        surpassedPb && phase === 'running'
                            ? 'border-amber-400 bg-amber-500/20'
                            : inPbCountdown
                              ? 'border-amber-500/70 bg-amber-500/10'
                              : 'border-border bg-card/85'
                    "
                >
                    <p class="flex items-center justify-center gap-1 text-[11px] font-medium uppercase tracking-wider text-amber-600 dark:text-amber-400">
                        <Trophy class="size-3.5" />
                        {{ exercise.laterality === 'unilateral' ? `${side} PB` : 'Exercise PB' }}
                    </p>
                    <p class="mt-1 text-xl font-bold tabular-nums">
                        {{ activePbSeconds > 0 ? formatDuration(activePbSeconds) : 'No PB Yet' }}
                    </p>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        <template v-if="activePbSeconds > 0">
                            At {{ formatWeight(weightKg) }}<template v-if="activePbDate"> · {{ activePbDate }}</template>
                        </template>
                        <template v-else-if="overallSidePbSeconds > 0">
                            Best overall: {{ formatDuration(overallSidePbSeconds) }}<template v-if="activePbDate"> · {{ activePbDate }}</template>
                        </template>
                        <template v-else>First set sets PB</template>
                    </p>
                </div>
            </div>

            <!-- 20-Second PB Countdown / Celebration Banner -->
            <div class="flex min-h-12 items-center justify-center">
                <div
                    v-if="phase === 'running' && surpassedPb"
                    class="flex items-center gap-2 rounded-full border border-amber-400 bg-amber-500/20 px-5 py-2 text-sm font-bold text-amber-700 shadow-lg shadow-amber-500/20 animate-bounce dark:text-amber-300"
                >
                    <Sparkles class="size-4 text-amber-500 dark:text-amber-300" />
                    <span>NEW PB! +{{ formatDuration(overPbSeconds) }} OVER</span>
                </div>
                <div
                    v-else-if="inPbCountdown"
                    class="flex items-center gap-2 rounded-full border border-amber-500/70 bg-amber-500/15 px-5 py-2 text-sm font-bold text-amber-700 animate-pulse dark:text-amber-300"
                >
                    <Flame class="size-4 text-amber-500 dark:text-amber-400" />
                    <span class="tabular-nums">PB IN {{ secondsToPb }}s — HOLD STEADY!</span>
                </div>
                <div
                    v-else-if="phase === 'running' && targetHit"
                    class="flex items-center gap-2 rounded-full border border-emerald-500/50 bg-emerald-500/15 px-4 py-1.5 text-xs font-semibold text-emerald-700 dark:text-emerald-300"
                >
                    <Check class="size-4" />
                    Target Reached — Keep Going!
                </div>
            </div>

            <!-- Concentric Dual-Ring Visual Timer -->
            <div class="relative flex items-center justify-center rounded-3xl border border-border/70 bg-card/80 p-5 shadow-xl backdrop-blur-md transition-all sm:p-7">
                <svg class="size-72 -rotate-90 sm:size-80" viewBox="0 0 300 300">
                    <!-- Outer Track (Program Target) -->
                    <circle
                        cx="150"
                        cy="150"
                        :r="outerRadius"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="12"
                        class="text-neutral-200 dark:text-neutral-800"
                    />
                    <circle
                        cx="150"
                        cy="150"
                        :r="outerRadius"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="12"
                        stroke-linecap="round"
                        :stroke-dasharray="outerCircumference"
                        :stroke-dashoffset="outerCircumference * (1 - outerProgress)"
                        class="transition-[stroke-dashoffset,color] duration-150"
                        :class="targetHit ? 'text-emerald-500 dark:text-emerald-400' : 'text-emerald-500'"
                    />

                    <!-- Inner Track (PB Pace) -->
                    <circle
                        cx="150"
                        cy="150"
                        :r="innerRadius"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="8"
                        class="text-neutral-100 dark:text-neutral-900"
                    />
                    <circle
                        v-if="activePbSeconds > 0"
                        cx="150"
                        cy="150"
                        :r="innerRadius"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="8"
                        stroke-linecap="round"
                        :stroke-dasharray="innerCircumference"
                        :stroke-dashoffset="innerCircumference * (1 - innerProgress)"
                        class="transition-[stroke-dashoffset,color] duration-150"
                        :class="
                            surpassedPb && phase === 'running'
                                ? 'text-amber-400 drop-shadow-[0_0_10px_rgba(252,211,77,0.8)] dark:text-amber-300'
                                : inPbCountdown
                                  ? 'text-amber-500 dark:text-amber-400'
                                  : 'text-amber-500/65'
                        "
                    />
                </svg>

                <!-- Center Clock / Prep Readout -->
                <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                    <template v-if="phase === 'prep'">
                        <span class="text-xs font-semibold uppercase tracking-widest text-amber-500 dark:text-amber-400">Get In Position</span>
                        <span class="mt-1 text-7xl font-black tabular-nums text-foreground">{{ prepSecondsLeft }}</span>
                    </template>
                    <template v-else>
                        <span class="font-mono text-5xl font-bold tracking-tight tabular-nums sm:text-6xl">
                            {{ formattedClock }}
                        </span>
                        <span class="mt-2 text-xs uppercase tracking-widest text-muted-foreground">
                            {{ phase === 'running' ? 'Holding' : phase === 'stopped' ? 'Stopped (-1s applied)' : activePbSeconds > 0 ? 'PB Pace Ready' : 'Ready' }}
                        </span>
                    </template>
                </div>
            </div>

            <!-- Weight Override Bar (when idle) -->
            <div v-if="phase === 'idle'" class="flex items-center gap-2 rounded-xl border border-border bg-card px-3 py-2">
                <span class="text-xs font-medium text-muted-foreground">Weight (kg):</span>
                <Button
                    type="button"
                    size="icon"
                    variant="ghost"
                    class="min-h-10 min-w-10"
                    @click="weightKg = Math.max(0, Number((weightKg - 2.5).toFixed(2)))"
                >
                    <Minus class="size-4" />
                </Button>
                <Input
                    v-model.number="weightKg"
                    type="number"
                    min="0"
                    step="0.5"
                    class="h-10 w-20 text-center font-semibold tabular-nums"
                />
                <Button
                    type="button"
                    size="icon"
                    variant="ghost"
                    class="min-h-10 min-w-10"
                    @click="weightKg = Number((weightKg + 2.5).toFixed(2))"
                >
                    <Plus class="size-4" />
                </Button>
                <button
                    type="button"
                    class="ml-1 text-xs font-medium text-muted-foreground underline hover:text-foreground"
                    @click="weightKg = 0"
                >
                    BW
                </button>
            </div>
        </main>

        <!-- Bottom Primary Control / Post-Stop Quick Save -->
        <footer class="relative z-10 mx-auto w-full max-w-2xl pb-[env(safe-area-inset-bottom)]">
            <div v-if="phase === 'idle'">
                <Button
                    type="button"
                    class="h-20 w-full rounded-2xl bg-emerald-500 text-2xl font-extrabold tracking-wide text-neutral-950 shadow-xl shadow-emerald-500/20 hover:bg-emerald-400 active:scale-[0.99]"
                    @click="startTimer"
                >
                    START
                </Button>
            </div>

            <div v-else-if="phase === 'prep' || phase === 'running'">
                <Button
                    type="button"
                    class="h-20 w-full rounded-2xl bg-rose-600 text-2xl font-extrabold tracking-wide text-white shadow-xl shadow-rose-600/30 hover:bg-rose-500 active:scale-[0.99]"
                    @click="stopTimer"
                >
                    <Square class="mr-3 size-6 fill-current" />
                    STOP
                </Button>
            </div>

            <div v-else class="space-y-3 rounded-2xl border border-border bg-card p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-muted-foreground">
                            Recorded Duration (-1s reaction offset)
                        </p>
                        <div class="mt-1 flex items-center gap-2">
                            <Button
                                type="button"
                                size="icon"
                                variant="outline"
                                class="min-h-11 min-w-11"
                                @click="adjustedSeconds = Math.max(1, adjustedSeconds - 1)"
                            >
                                <Minus class="size-4" />
                            </Button>
                            <span class="min-w-20 text-center font-mono text-2xl font-bold tabular-nums">
                                {{ formatDuration(adjustedSeconds) }}
                            </span>
                            <Button
                                type="button"
                                size="icon"
                                variant="outline"
                                class="min-h-11 min-w-11"
                                @click="adjustedSeconds++"
                            >
                                <Plus class="size-4" />
                            </Button>
                        </div>
                    </div>

                    <Badge v-if="willBeNewPb" class="bg-amber-500 text-neutral-950 font-bold">
                        <Trophy class="mr-1 size-3.5" /> NEW PB!
                    </Badge>
                </div>

                <div class="flex flex-col gap-2 sm:flex-row">
                    <Button
                        type="button"
                        variant="outline"
                        class="min-h-12"
                        @click="resetTimer"
                    >
                        <RotateCcw class="mr-2 size-4" />
                        Discard
                    </Button>
                    <Button
                        type="button"
                        class="min-h-12 flex-1 bg-emerald-500 font-bold text-neutral-950 hover:bg-emerald-400"
                        :disabled="saving"
                        @click="requestSaveSet(false)"
                    >
                        <Check class="mr-2 size-4" />
                        Save Set ({{ formatWeight(weightKg) }})
                    </Button>
                    <Button
                        v-if="exercise.laterality === 'unilateral'"
                        type="button"
                        class="min-h-12 flex-1 bg-amber-400 font-bold text-neutral-950 hover:bg-amber-300"
                        :disabled="saving"
                        @click="requestSaveSet(true)"
                    >
                        Save &amp; Switch to {{ side === 'left' ? 'Right' : 'Left' }}
                    </Button>
                </div>
            </div>
        </footer>

        <!-- Pre-Save Confirmation Dialog -->
        <Dialog :open="pendingSaveSwitch !== null" @update:open="if (!$event) pendingSaveSwitch = null;">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Confirm Timed Set</DialogTitle>
                    <DialogDescription>
                        Log <strong>{{ formatDuration(adjustedSeconds) }}</strong> ({{ formatWeight(weightKg) }})
                        for <strong>{{ exercise.name }}</strong>
                        <template v-if="exercise.laterality === 'unilateral'">
                            on your <strong class="capitalize">{{ side }}</strong> side
                        </template>?
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button type="button" variant="outline" @click="pendingSaveSwitch = null">Cancel</Button>
                    <Button
                        type="button"
                        class="bg-emerald-600 text-white hover:bg-emerald-700"
                        :disabled="saving"
                        @click="confirmSaveSet"
                    >
                        Confirm &amp; Save
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
