<script setup lang="ts">
import InputError from '@/components/InputError.vue';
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
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { exerciseTypeLabel, formatDuration, formatWeight, ISO_WEEKDAYS, isTimedType } from '@/lib/momentum';
import type { BreadcrumbItem, ExerciseSummary } from '@/types';
import ExerciseController from '@actions/App/Http/Controllers/ExerciseController';
import ProgramController from '@actions/App/Http/Controllers/ProgramController';
import { index as programsIndex } from '@routes/programs/index';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { CalendarClock, Check, Coffee, Pencil, Plus, Repeat, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';

interface ProgramItemDto {
    id: number;
    exercise_id: number;
    exercise: ExerciseSummary | null;
    schedule_mode: 'fixed' | 'flexible';
    days_of_week: number[];
    weekly_target_sessions: number | null;
    sort_order: number;
    target_sets: number;
    target_reps: number | null;
    target_duration_seconds: number | null;
    target_weight_kg: number;
}

interface ProgramDto {
    id: number;
    name: string;
    description: string | null;
    is_active: boolean;
    items: ProgramItemDto[];
}

interface DeloadInfo {
    is_deload_week: boolean;
    week_start_date: string;
    week_end_date: string;
    notes: string | null;
}

const props = defineProps<{
    programs: ProgramDto[];
    exercises: ExerciseSummary[];
    deload: DeloadInfo;
}>();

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

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Programmes', href: programsIndex.url() }];

const programModalOpen = ref(false);
const editingProgram = ref<ProgramDto | null>(null);

const programForm = useForm({
    name: '',
    description: '',
    is_active: true as boolean,
});

function openCreateProgram() {
    editingProgram.value = null;
    programForm.reset();
    programForm.is_active = true;
    programModalOpen.value = true;
}

function openEditProgram(prog: ProgramDto) {
    editingProgram.value = prog;
    programForm.name = prog.name;
    programForm.description = prog.description ?? '';
    programForm.is_active = prog.is_active;
    programModalOpen.value = true;
}

function submitProgram() {
    if (editingProgram.value) {
        programForm.patch(ProgramController.update.url(editingProgram.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                programModalOpen.value = false;
            },
        });
    } else {
        programForm.post(ProgramController.store.url(), {
            preserveScroll: true,
            onSuccess: () => {
                programModalOpen.value = false;
                programForm.reset();
            },
        });
    }
}

function toggleProgramActive(prog: ProgramDto) {
    router.patch(
        ProgramController.update.url(prog.id),
        {
            name: prog.name,
            description: prog.description,
            is_active: !prog.is_active,
        },
        { preserveScroll: true },
    );
}

function deleteProgram(prog: ProgramDto) {
    if (!window.confirm(`Delete programme "${prog.name}"?`)) return;
    router.delete(ProgramController.destroy.url(prog.id), { preserveScroll: true });
}

// Program Item Modal
const itemModalOpen = ref(false);
const targetProgramId = ref<number | null>(null);
const editingItem = ref<ProgramItemDto | null>(null);

const itemForm = useForm({
    exercise_id: 0,
    schedule_mode: 'fixed' as 'fixed' | 'flexible',
    days_of_week: [1] as number[],
    weekly_target_sessions: 3,
    target_sets: 3,
    target_reps: 10,
    target_duration_seconds: 45,
    target_weight_kg: 0,
});

const selectedExercise = computed(() => props.exercises.find((e) => e.id === Number(itemForm.exercise_id)) ?? null);
const selectedExerciseIsTimed = computed(() => (selectedExercise.value ? isTimedType(selectedExercise.value.type) : false));

function onExerciseChange() {
    if (!selectedExercise.value) return;
    itemForm.target_weight_kg = selectedExercise.value.default_weight_kg ?? 0;
    if (isTimedType(selectedExercise.value.type)) {
        itemForm.target_duration_seconds = selectedExercise.value.target_duration_seconds ?? 45;
    }
}

function openAddItem(prog: ProgramDto) {
    editingItem.value = null;
    targetProgramId.value = prog.id;
    const first = props.exercises[0];
    itemForm.exercise_id = first?.id ?? 0;
    itemForm.schedule_mode = 'fixed';
    itemForm.days_of_week = [1, 4];
    itemForm.weekly_target_sessions = 3;
    itemForm.target_sets = 3;
    itemForm.target_reps = 10;
    itemForm.target_duration_seconds = first?.target_duration_seconds ?? 45;
    itemForm.target_weight_kg = first?.default_weight_kg ?? 0;
    itemModalOpen.value = true;
}

function openEditItem(prog: ProgramDto, item: ProgramItemDto) {
    editingItem.value = item;
    targetProgramId.value = prog.id;
    itemForm.exercise_id = item.exercise_id;
    itemForm.schedule_mode = item.schedule_mode ?? 'fixed';
    itemForm.days_of_week = item.days_of_week.length > 0 ? [...item.days_of_week] : [1, 4];
    itemForm.weekly_target_sessions = item.weekly_target_sessions ?? 3;
    itemForm.target_sets = item.target_sets;
    itemForm.target_reps = item.target_reps ?? 10;
    itemForm.target_duration_seconds = item.target_duration_seconds ?? item.exercise?.target_duration_seconds ?? 45;
    itemForm.target_weight_kg = item.target_weight_kg ?? 0;
    itemModalOpen.value = true;
}

function toggleDay(dayValue: number) {
    const idx = itemForm.days_of_week.indexOf(dayValue);
    if (idx >= 0) {
        if (itemForm.days_of_week.length > 1) {
            itemForm.days_of_week.splice(idx, 1);
        }
    } else {
        itemForm.days_of_week.push(dayValue);
        itemForm.days_of_week.sort((a, b) => a - b);
    }
}

function submitItem() {
    if (editingItem.value) {
        itemForm.patch(ProgramController.updateItem.url(editingItem.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                itemModalOpen.value = false;
            },
        });
    } else if (targetProgramId.value) {
        itemForm.post(ProgramController.storeItem.url(targetProgramId.value), {
            preserveScroll: true,
            onSuccess: () => {
                itemModalOpen.value = false;
            },
        });
    }
}

function deleteItem(item: ProgramItemDto) {
    router.delete(ProgramController.destroyItem.url(item.id), { preserveScroll: true });
}

function dayLabels(days: number[]): string {
    return ISO_WEEKDAYS.filter((d) => days.includes(d.value))
        .map((d) => d.short)
        .join(', ');
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Programmes" />

        <div class="mx-auto flex w-full max-w-5xl flex-col gap-5 p-4 md:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Programmes</h1>
                    <p class="text-sm text-muted-foreground">
                        Schedule exercises by day of the week and define target sets and reps/duration.
                    </p>
                </div>
                <Button class="min-h-11 bg-emerald-600 text-white hover:bg-emerald-700" @click="openCreateProgram">
                    <Plus class="mr-2 size-4" />
                    New Programme
                </Button>
            </div>

            <!-- Deload / Rest Week Banner -->
            <Card
                :class="
                    deload.is_deload_week
                        ? 'border-sky-500/50 bg-sky-500/8'
                        : 'border-border/80'
                "
            >
                <CardContent class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-3">
                        <div
                            class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-lg"
                            :class="deload.is_deload_week ? 'bg-sky-500/20 text-sky-600 dark:text-sky-300' : 'bg-muted text-muted-foreground'"
                        >
                            <Coffee class="size-4" />
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-sm font-semibold">
                                    {{ deload.is_deload_week ? 'Deload / Recovery Week Active' : 'Deload / Rest Week' }}
                                </h2>
                                <Badge v-if="deload.is_deload_week" class="bg-sky-600 text-white">Protected</Badge>
                            </div>
                            <p class="mt-0.5 text-xs text-muted-foreground">
                                <template v-if="deload.is_deload_week">
                                    Week of {{ deload.week_start_date }} to {{ deload.week_end_date }}. Your weekly streak and programme adherence are protected while you recover.
                                </template>
                                <template v-else>
                                    Taking a planned recovery week? Mark this week ({{ deload.week_start_date }} – {{ deload.week_end_date }}) as a deload so your streaks and adherence aren't penalized.
                                </template>
                            </p>
                        </div>
                    </div>
                    <Button
                        :variant="deload.is_deload_week ? 'outline' : 'secondary'"
                        size="sm"
                        class="min-h-10 shrink-0"
                        :disabled="togglingDeload"
                        @click="toggleDeloadWeek"
                    >
                        {{ deload.is_deload_week ? 'End Deload Week' : 'Start Deload Week' }}
                    </Button>
                </CardContent>
            </Card>

            <div v-if="programs.length === 0" class="rounded-xl border border-dashed border-border p-10 text-center">
                <CalendarClock class="mx-auto size-10 text-muted-foreground/60" />
                <h2 class="mt-3 text-base font-semibold">No programmes yet</h2>
                <p class="mt-1 text-sm text-muted-foreground">Create a training programme to populate your Today screen automatically.</p>
                <Button class="mt-4 min-h-11" @click="openCreateProgram">
                    <Plus class="mr-2 size-4" />
                    Create Programme
                </Button>
            </div>

            <div v-else class="space-y-5">
                <Card v-for="prog in programs" :key="prog.id">
                    <CardHeader>
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <CardTitle class="text-lg">{{ prog.name }}</CardTitle>
                                    <Badge :class="prog.is_active ? 'bg-emerald-600 text-white' : ''" :variant="prog.is_active ? 'default' : 'secondary'">
                                        {{ prog.is_active ? 'Active' : 'Paused' }}
                                    </Badge>
                                </div>
                                <CardDescription v-if="prog.description" class="mt-1">{{ prog.description }}</CardDescription>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <Button variant="outline" size="sm" class="min-h-10" @click="toggleProgramActive(prog)">
                                    <Check v-if="!prog.is_active" class="mr-1.5 size-3.5" />
                                    {{ prog.is_active ? 'Pause' : 'Activate' }}
                                </Button>
                                <Button variant="outline" size="sm" class="min-h-10" @click="openEditProgram(prog)">
                                    <Pencil class="mr-1.5 size-3.5" />
                                    Edit
                                </Button>
                                <Button
                                    size="sm"
                                    class="min-h-10 bg-emerald-600 text-white hover:bg-emerald-700"
                                    :disabled="exercises.length === 0"
                                    @click="openAddItem(prog)"
                                >
                                    <Plus class="mr-1.5 size-3.5" />
                                    Add Exercise
                                </Button>
                                <Button variant="ghost" size="sm" class="min-h-10 text-destructive hover:text-destructive" @click="deleteProgram(prog)">
                                    <Trash2 class="size-4" />
                                </Button>
                            </div>
                        </div>

                        <!-- Weekly Day Summary Strip -->
                        <div class="mt-3 grid grid-cols-7 gap-1.5">
                            <div
                                v-for="day in ISO_WEEKDAYS"
                                :key="day.value"
                                class="rounded-lg border border-border/70 bg-muted/40 px-2 py-1.5 text-center"
                            >
                                <p class="text-[11px] font-semibold uppercase text-muted-foreground">{{ day.short }}</p>
                                <p class="text-sm font-bold tabular-nums">
                                    {{ prog.items.filter((i) => i.days_of_week.includes(day.value)).length }}
                                </p>
                            </div>
                        </div>
                    </CardHeader>

                    <CardContent>
                        <div v-if="exercises.length === 0" class="rounded-lg border border-dashed border-border p-4 text-center text-sm text-muted-foreground">
                            Add exercises in the
                            <Link :href="ExerciseController.index.url()" class="underline">Exercise Library</Link>
                            first.
                        </div>
                        <div v-else-if="prog.items.length === 0" class="rounded-lg border border-dashed border-border p-4 text-center text-sm text-muted-foreground">
                            No exercises scheduled in this programme yet.
                        </div>
                        <div v-else class="divide-y divide-border rounded-lg border border-border">
                            <div
                                v-for="item in prog.items"
                                :key="item.id"
                                class="flex flex-col gap-2 p-3 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-semibold">{{ item.exercise?.name ?? 'Unknown' }}</span>
                                        <Badge v-if="item.exercise" variant="secondary">
                                            {{ exerciseTypeLabel(item.exercise.type) }}
                                        </Badge>
                                        <Badge v-if="item.exercise?.laterality === 'unilateral'" variant="outline">L &amp; R</Badge>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground">
                                        <span v-if="item.schedule_mode === 'flexible'" class="inline-flex items-center gap-1">
                                            <Repeat class="size-3 text-emerald-500" />
                                            Flexible:
                                            <strong class="text-foreground">{{ item.weekly_target_sessions ?? 3 }}× / week</strong>
                                        </span>
                                        <span v-else>Days: <strong class="text-foreground">{{ dayLabels(item.days_of_week) }}</strong></span>
                                        <span>
                                            Target:
                                            <strong class="text-foreground">
                                                {{ item.target_sets }} ×
                                                <template v-if="item.exercise && isTimedType(item.exercise.type)">
                                                    {{ formatDuration(item.target_duration_seconds) }}
                                                </template>
                                                <template v-else>
                                                    {{ item.target_reps }} reps
                                                </template>
                                            </strong>
                                            · {{ formatWeight(item.target_weight_kg) }}
                                        </span>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2">
                                    <Button variant="outline" size="sm" class="min-h-10" @click="openEditItem(prog, item)">
                                        <Pencil class="mr-1.5 size-3.5" />
                                        Edit
                                    </Button>
                                    <Button variant="ghost" size="sm" class="min-h-10 text-destructive hover:text-destructive" @click="deleteItem(item)">
                                        <Trash2 class="size-4" />
                                    </Button>
                                </div>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>

        <!-- Programme Create/Edit Modal -->
        <Dialog v-model:open="programModalOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{{ editingProgram ? 'Edit Programme' : 'New Programme' }}</DialogTitle>
                    <DialogDescription>Give your training block a name and toggle whether it's active on Today.</DialogDescription>
                </DialogHeader>
                <form class="space-y-4" @submit.prevent="submitProgram">
                    <div class="grid gap-1.5">
                        <Label for="prog-name">Programme Name</Label>
                        <Input id="prog-name" v-model="programForm.name" required placeholder="e.g., Strength & Hip Mobility" class="min-h-11" />
                        <InputError :message="programForm.errors.name" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="prog-desc">Description (optional)</Label>
                        <Input id="prog-desc" v-model="programForm.description" placeholder="Mon/Thu lower strength + daily mobility" class="min-h-11" />
                        <InputError :message="programForm.errors.description" />
                    </div>
                    <DialogFooter>
                        <Button type="button" variant="outline" class="min-h-11" @click="programModalOpen = false">Cancel</Button>
                        <Button type="submit" class="min-h-11 bg-emerald-600 text-white hover:bg-emerald-700" :disabled="programForm.processing">
                            {{ editingProgram ? 'Save Changes' : 'Create Programme' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Programme Item Modal -->
        <Dialog v-model:open="itemModalOpen">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{{ editingItem ? 'Edit Scheduled Exercise' : 'Add Exercise to Programme' }}</DialogTitle>
                    <DialogDescription>Pick scheduled days and target sets, reps/duration, and default weight.</DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitItem">
                    <div class="grid gap-1.5">
                        <Label for="item-ex">Exercise</Label>
                        <select
                            id="item-ex"
                            v-model.number="itemForm.exercise_id"
                            class="min-h-11 w-full rounded-md border border-input bg-background px-3 text-sm"
                            @change="onExerciseChange"
                        >
                            <option v-for="ex in exercises" :key="ex.id" :value="ex.id">
                                {{ ex.name }} ({{ exerciseTypeLabel(ex.type) }})
                            </option>
                        </select>
                        <InputError :message="itemForm.errors.exercise_id" />
                    </div>

                    <div class="grid gap-2">
                        <Label>Schedule Type</Label>
                        <div class="grid grid-cols-2 rounded-lg border border-border bg-muted p-1">
                            <button
                                type="button"
                                class="min-h-10 rounded-md px-3 text-xs font-semibold transition-colors"
                                :class="
                                    itemForm.schedule_mode === 'fixed'
                                        ? 'bg-background text-foreground shadow-xs'
                                        : 'text-muted-foreground hover:text-foreground'
                                "
                                @click="itemForm.schedule_mode = 'fixed'"
                            >
                                Fixed Days (Mon–Sun)
                            </button>
                            <button
                                type="button"
                                class="min-h-10 rounded-md px-3 text-xs font-semibold transition-colors"
                                :class="
                                    itemForm.schedule_mode === 'flexible'
                                        ? 'bg-background text-foreground shadow-xs'
                                        : 'text-muted-foreground hover:text-foreground'
                                "
                                @click="itemForm.schedule_mode = 'flexible'"
                            >
                                Flexible (N× / week)
                            </button>
                        </div>
                    </div>

                    <div v-if="itemForm.schedule_mode === 'fixed'" class="grid gap-1.5">
                        <Label>Scheduled Days</Label>
                        <div class="grid grid-cols-7 gap-1.5">
                            <button
                                v-for="day in ISO_WEEKDAYS"
                                :key="day.value"
                                type="button"
                                class="min-h-11 rounded-md border text-xs font-semibold transition-colors"
                                :class="
                                    itemForm.days_of_week.includes(day.value)
                                        ? 'border-emerald-600 bg-emerald-600 text-white'
                                        : 'border-border bg-background text-foreground hover:bg-muted'
                                "
                                @click="toggleDay(day.value)"
                            >
                                {{ day.short }}
                            </button>
                        </div>
                        <InputError :message="itemForm.errors.days_of_week" />
                    </div>

                    <div v-else class="grid gap-1.5">
                        <Label>Sessions Per Week (Mon–Sun)</Label>
                        <div class="grid grid-cols-7 gap-1.5">
                            <button
                                v-for="n in 7"
                                :key="n"
                                type="button"
                                class="min-h-11 rounded-md border text-xs font-semibold transition-colors"
                                :class="
                                    itemForm.weekly_target_sessions === n
                                        ? 'border-emerald-600 bg-emerald-600 text-white'
                                        : 'border-border bg-background text-foreground hover:bg-muted'
                                "
                                @click="itemForm.weekly_target_sessions = n"
                            >
                                {{ n }}×
                            </button>
                        </div>
                        <p class="text-xs text-muted-foreground">
                            Appears on Today until you hit {{ itemForm.weekly_target_sessions }} session{{ itemForm.weekly_target_sessions === 1 ? '' : 's' }} this week.
                        </p>
                        <InputError :message="itemForm.errors.weekly_target_sessions" />
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div class="grid gap-1.5">
                            <Label for="item-sets">Target Sets</Label>
                            <Input id="item-sets" v-model.number="itemForm.target_sets" type="number" min="1" max="50" class="min-h-11" />
                            <InputError :message="itemForm.errors.target_sets" />
                        </div>

                        <div v-if="selectedExerciseIsTimed" class="grid gap-1.5">
                            <Label for="item-dur">Duration (sec)</Label>
                            <Input id="item-dur" v-model.number="itemForm.target_duration_seconds" type="number" min="1" max="7200" class="min-h-11" />
                            <InputError :message="itemForm.errors.target_duration_seconds" />
                        </div>
                        <div v-else class="grid gap-1.5">
                            <Label for="item-reps">Target Reps</Label>
                            <Input id="item-reps" v-model.number="itemForm.target_reps" type="number" min="1" max="1000" class="min-h-11" />
                            <InputError :message="itemForm.errors.target_reps" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="item-weight">Default Weight (kg)</Label>
                            <Input id="item-weight" v-model.number="itemForm.target_weight_kg" type="number" min="0" step="0.5" class="min-h-11" />
                            <InputError :message="itemForm.errors.target_weight_kg" />
                        </div>
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="outline" class="min-h-11" @click="itemModalOpen = false">Cancel</Button>
                        <Button type="submit" class="min-h-11 bg-emerald-600 text-white hover:bg-emerald-700" :disabled="itemForm.processing">
                            {{ editingItem ? 'Save Target' : 'Add to Programme' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
