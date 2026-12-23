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
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { exerciseTypeLabel, formatDuration, formatWeight, isTimedType, localTodayIso } from '@/lib/momentum';
import type { BreadcrumbItem, ExerciseSummary, LoggedSet, Side } from '@/types';
import DataTransferController from '@actions/App/Http/Controllers/DataTransferController';
import WorkoutLogController from '@actions/App/Http/Controllers/WorkoutLogController';
import { csv as exportCsv, json as exportJson } from '@routes/data/export/index';
import { preview as dataImportPreview } from '@routes/data/import/index';
import { index as historyIndex } from '@routes/history/index';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Calendar, ChevronLeft, ChevronRight, Download, FileUp, History as HistoryIcon, Pencil, Plus, Trash2, Trophy } from '@lucide/vue';
import { computed, ref } from 'vue';

interface HistoryExerciseGroup {
    exercise: ExerciseSummary;
    sets: LoggedSet[];
}

interface HistoryDay {
    date: string;
    label: string;
    total_sets: number;
    pb_count: number;
    exercises: HistoryExerciseGroup[];
}

const props = defineProps<{
    selectedDate: string | null;
    selectedMonth: string;
    selectedMonthLabel: string;
    activeDatesInMonth: Record<string, number>;
    days: HistoryDay[];
    exercises: ExerciseSummary[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'History', href: historyIndex.url() }];

function shiftMonth(delta: number) {
    const [y, m] = props.selectedMonth.split('-').map(Number);
    const d = new Date(y, m - 1 + delta, 1);
    const next = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
    router.visit(historyIndex.url({ query: { month: next } }), { preserveScroll: true });
}

function selectDay(dateStr: string | null) {
    router.visit(
        historyIndex.url({
            query: dateStr ? { date: dateStr, month: props.selectedMonth } : { month: props.selectedMonth },
        }),
        { preserveScroll: true },
    );
}

const monthCalendarDays = computed(() => {
    const [y, m] = props.selectedMonth.split('-').map(Number);
    const daysInMonth = new Date(y, m, 0).getDate();
    const list: { date: string; day: number; count: number }[] = [];
    for (let d = 1; d <= daysInMonth; d++) {
        const dateStr = `${y}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
        list.push({ date: dateStr, day: d, count: props.activeDatesInMonth[dateStr] ?? 0 });
    }
    return list;
});

// Edit Set Modal
const editModalOpen = ref(false);
const editingSet = ref<{ set: LoggedSet; exercise: ExerciseSummary } | null>(null);
const editForm = useForm({
    reps: 10,
    duration_seconds: 30,
    weight_kg: 0,
    side: 'both' as Side,
    notes: '',
});

function openEditSet(exercise: ExerciseSummary, set: LoggedSet) {
    editingSet.value = { exercise, set };
    editForm.reps = set.reps ?? 10;
    editForm.duration_seconds = set.duration_seconds ?? 30;
    editForm.weight_kg = set.weight_kg ?? 0;
    editForm.side = set.side;
    editForm.notes = set.notes ?? '';
    editModalOpen.value = true;
}

function submitEditSet() {
    if (!editingSet.value) return;
    editForm.patch(WorkoutLogController.update.url(editingSet.value.set.id), {
        preserveScroll: true,
        onSuccess: () => {
            editModalOpen.value = false;
        },
    });
}

const pendingDelete = ref<{ id: number; exerciseName: string; summary: string } | null>(null);
const deletingSet = ref(false);
const backfillConfirmOpen = ref(false);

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

// Backfill Past Set Modal
const backfillOpen = ref(false);
const backfillForm = useForm({
    exercise_id: props.exercises[0]?.id ?? 0,
    logged_for_date: props.selectedDate ?? localTodayIso(),
    side: 'both' as Side,
    reps: 10,
    duration_seconds: 30,
    weight_kg: 0,
});

const backfillExercise = computed(() => props.exercises.find((e) => e.id === Number(backfillForm.exercise_id)) ?? null);

function openBackfill() {
    const first = props.exercises[0];
    backfillForm.exercise_id = first?.id ?? 0;
    backfillForm.logged_for_date = props.selectedDate ?? localTodayIso();
    backfillForm.side = first?.laterality === 'unilateral' ? 'left' : 'both';
    backfillForm.weight_kg = first?.default_weight_kg ?? 0;
    backfillOpen.value = true;
}

function onBackfillExerciseChange() {
    if (!backfillExercise.value) return;
    backfillForm.side = backfillExercise.value.laterality === 'unilateral' ? 'left' : 'both';
    backfillForm.weight_kg = backfillExercise.value.default_weight_kg ?? 0;
}

function submitBackfill() {
    backfillConfirmOpen.value = true;
}

function confirmBackfill() {
    backfillForm.post(WorkoutLogController.store.url(), {
        preserveScroll: true,
        onSuccess: () => {
            backfillConfirmOpen.value = false;
            backfillOpen.value = false;
        },
    });
}

// Export / Import
const selectedFile = ref<File | null>(null);
const previewSummary = ref<Record<string, number> | null>(null);
const previewError = ref<string | null>(null);
const previewLoading = ref(false);
const importing = ref(false);

async function onFileSelected(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    selectedFile.value = file;
    previewSummary.value = null;
    previewError.value = null;
    if (!file) return;

    previewLoading.value = true;
    try {
        const body = new FormData();
        body.append('file', file);
        const token = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;
        const csrfCookie = document.cookie
            .split('; ')
            .find((c) => c.startsWith('XSRF-TOKEN='))
            ?.split('=')[1];

        const res = await fetch(dataImportPreview.url(), {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                ...(token ? { 'X-CSRF-TOKEN': token } : {}),
                ...(csrfCookie ? { 'X-XSRF-TOKEN': decodeURIComponent(csrfCookie) } : {}),
            },
            body,
        });

        if (!res.ok) {
            previewError.value = 'Could not parse file. Use a Momentum JSON backup or CSV log export.';
            return;
        }
        const json = await res.json();
        previewSummary.value = json.summary;
    } catch {
        previewError.value = 'Failed to preview import file.';
    } finally {
        previewLoading.value = false;
    }
}

function confirmImport() {
    if (!selectedFile.value) return;
    importing.value = true;
    router.post(
        DataTransferController.import.url(),
        { file: selectedFile.value },
        {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                selectedFile.value = null;
                previewSummary.value = null;
            },
            onFinish: () => {
                importing.value = false;
            },
        },
    );
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="History & Backup" />

        <div class="mx-auto flex w-full max-w-5xl flex-col gap-5 p-4 md:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Workout History</h1>
                    <p class="text-sm text-muted-foreground">Browse, edit, or backfill workouts day-by-day, and export or import your data.</p>
                </div>

                <Button class="min-h-11 bg-emerald-600 text-white hover:bg-emerald-700" :disabled="exercises.length === 0" @click="openBackfill">
                    <Plus class="mr-2 size-4" />
                    Backfill Past Set
                </Button>
            </div>

            <!-- Month Navigator & Day Pills -->
            <Card>
                <CardHeader class="pb-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <Button variant="outline" size="icon" class="min-h-10 min-w-10" @click="shiftMonth(-1)">
                                <ChevronLeft class="size-4" />
                            </Button>
                            <span class="min-w-36 text-center text-base font-semibold">{{ selectedMonthLabel }}</span>
                            <Button variant="outline" size="icon" class="min-h-10 min-w-10" @click="shiftMonth(1)">
                                <ChevronRight class="size-4" />
                            </Button>
                        </div>

                        <Button v-if="selectedDate" variant="outline" size="sm" class="min-h-10" @click="selectDay(null)">
                            <Calendar class="mr-1.5 size-3.5" />
                            Show Full Month
                        </Button>
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="flex flex-wrap gap-1.5">
                        <button
                            v-for="d in monthCalendarDays"
                            :key="d.date"
                            type="button"
                            class="flex min-h-10 min-w-10 flex-col items-center justify-center rounded-lg border px-2 text-xs font-medium transition-colors"
                            :class="
                                selectedDate === d.date
                                    ? 'border-emerald-600 bg-emerald-600 text-white'
                                    : d.count > 0
                                      ? 'border-emerald-500/40 bg-emerald-500/12 text-emerald-700 dark:text-emerald-300'
                                      : 'border-border/60 text-muted-foreground hover:bg-muted'
                            "
                            @click="selectDay(selectedDate === d.date ? null : d.date)"
                        >
                            <span class="tabular-nums">{{ d.day }}</span>
                            <span v-if="d.count > 0" class="text-[9px] leading-none opacity-80">{{ d.count }}s</span>
                        </button>
                    </div>
                </CardContent>
            </Card>

            <!-- Daily History Feed -->
            <div v-if="days.length === 0" class="rounded-xl border border-dashed border-border p-10 text-center">
                <HistoryIcon class="mx-auto size-10 text-muted-foreground/60" />
                <h2 class="mt-3 text-base font-semibold">No workouts logged for this selection</h2>
                <p class="mt-1 text-sm text-muted-foreground">Pick another month/day or backfill a session.</p>
            </div>

            <div v-else class="space-y-4">
                <Card v-for="day in days" :key="day.date">
                    <CardHeader class="pb-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <CardTitle class="text-base">{{ day.label }}</CardTitle>
                                <CardDescription class="text-xs">{{ day.total_sets }} sets logged</CardDescription>
                            </div>
                            <Badge v-if="day.pb_count > 0" class="bg-amber-500/15 text-amber-700 dark:text-amber-300">
                                <Trophy class="mr-1 size-3" /> {{ day.pb_count }} PB{{ day.pb_count > 1 ? 's' : '' }}
                            </Badge>
                        </div>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <div
                            v-for="group in day.exercises"
                            :key="group.exercise.id"
                            class="rounded-lg border border-border/70 bg-muted/25 p-3"
                        >
                            <div class="mb-2 flex flex-wrap items-center gap-2">
                                <span class="font-semibold">{{ group.exercise.name }}</span>
                                <Badge variant="secondary">{{ exerciseTypeLabel(group.exercise.type) }}</Badge>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <div
                                    v-for="set in group.sets"
                                    :key="set.id"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-border bg-background px-2.5 py-1.5 text-xs"
                                >
                                    <span v-if="set.side !== 'both'" class="font-semibold uppercase text-muted-foreground">
                                        {{ set.side === 'left' ? 'L' : 'R' }}
                                    </span>
                                    <span>S{{ set.set_number }}:</span>
                                    <span class="font-semibold tabular-nums">
                                        {{ isTimedType(group.exercise.type) ? formatDuration(set.duration_seconds) : `${set.reps} reps` }}
                                    </span>
                                    <span class="text-muted-foreground">· {{ formatWeight(set.weight_kg) }}</span>
                                    <Badge v-if="set.program_name" variant="outline" class="px-1.5 py-0 text-[10px]">
                                        {{ set.program_name }}
                                    </Badge>
                                    <Trophy v-if="set.is_pb" class="size-3.5 text-amber-500" />
                                    <button
                                        type="button"
                                        class="ml-1 rounded p-0.5 text-muted-foreground hover:text-foreground"
                                        @click="openEditSet(group.exercise, set)"
                                        title="Edit set"
                                    >
                                        <Pencil class="size-3" />
                                    </button>
                                    <button
                                        type="button"
                                        class="rounded p-0.5 text-muted-foreground hover:text-destructive"
                                        @click="requestDeleteSet(group.exercise, set)"
                                        title="Delete set"
                                    >
                                        <Trash2 class="size-3" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Export & Import Card -->
            <Card>
                <CardHeader>
                    <CardTitle>Export &amp; Import Data</CardTitle>
                    <CardDescription>
                        Download a complete JSON backup (exercises, programmes, logs) or CSV log spreadsheet, or restore/merge from file.
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div class="flex flex-wrap gap-3">
                        <Button variant="outline" as-child class="min-h-11">
                            <a :href="exportJson.url()">
                                <Download class="mr-2 size-4" />
                                Export Full JSON Backup
                            </a>
                        </Button>
                        <Button variant="outline" as-child class="min-h-11">
                            <a :href="exportCsv.url()">
                                <Download class="mr-2 size-4" />
                                Export Logs CSV
                            </a>
                        </Button>
                    </div>

                    <div class="rounded-lg border border-dashed border-border p-4">
                        <label class="mb-2 flex items-center gap-2 text-sm font-medium">
                            <FileUp class="size-4 text-emerald-500" />
                            Import Backup (JSON or CSV)
                        </label>
                        <input
                            type="file"
                            accept=".json,.csv,application/json,text/csv"
                            class="block w-full text-sm text-muted-foreground file:mr-4 file:min-h-10 file:rounded-md file:border-0 file:bg-secondary file:px-4 file:text-sm file:font-medium file:text-secondary-foreground"
                            @change="onFileSelected"
                        />

                        <p v-if="previewLoading" class="mt-2 text-xs text-muted-foreground">Analyzing file...</p>
                        <p v-if="previewError" class="mt-2 text-xs text-destructive">{{ previewError }}</p>

                        <div v-if="previewSummary" class="mt-3 flex flex-col gap-3 rounded-lg bg-muted/50 p-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="text-xs space-y-0.5">
                                <p class="font-semibold">Dry-Run Preview:</p>
                                <p class="text-muted-foreground">
                                    {{ previewSummary.exercises_created }} new exercises · {{ previewSummary.programs_created }} new programmes ·
                                    {{ previewSummary.logs_imported }} sets to import ({{ previewSummary.logs_skipped }} duplicates skipped)
                                </p>
                            </div>
                            <Button
                                type="button"
                                class="min-h-11 bg-emerald-600 text-white hover:bg-emerald-700"
                                :disabled="importing"
                                @click="confirmImport"
                            >
                                Confirm Import
                            </Button>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Edit Set Modal -->
        <Dialog v-model:open="editModalOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Edit Set — {{ editingSet?.exercise.name }}</DialogTitle>
                    <DialogDescription>PBs across this exercise will automatically recalculate.</DialogDescription>
                </DialogHeader>
                <form class="space-y-4" @submit.prevent="submitEditSet">
                    <div v-if="editingSet?.exercise.laterality === 'unilateral'" class="grid gap-1.5">
                        <Label>Side</Label>
                        <div class="grid grid-cols-2 gap-2">
                            <Button type="button" :variant="editForm.side === 'left' ? 'default' : 'outline'" @click="editForm.side = 'left'">
                                Left
                            </Button>
                            <Button type="button" :variant="editForm.side === 'right' ? 'default' : 'outline'" @click="editForm.side = 'right'">
                                Right
                            </Button>
                        </div>
                    </div>

                    <div v-if="editingSet && isTimedType(editingSet.exercise.type)" class="grid gap-1.5">
                        <Label for="edit-dur">Duration (seconds)</Label>
                        <Input id="edit-dur" v-model.number="editForm.duration_seconds" type="number" min="1" class="min-h-11" />
                    </div>
                    <div v-else class="grid gap-1.5">
                        <Label for="edit-reps">Reps</Label>
                        <Input id="edit-reps" v-model.number="editForm.reps" type="number" min="1" class="min-h-11" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="edit-weight">Weight (kg)</Label>
                        <Input id="edit-weight" v-model.number="editForm.weight_kg" type="number" min="0" step="0.5" class="min-h-11" />
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="outline" class="min-h-11" @click="editModalOpen = false">Cancel</Button>
                        <Button type="submit" class="min-h-11 bg-emerald-600 text-white hover:bg-emerald-700" :disabled="editForm.processing">
                            Save Changes
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Backfill Modal -->
        <Dialog v-model:open="backfillOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Backfill Past Set</DialogTitle>
                    <DialogDescription>Log a set onto any date in your history.</DialogDescription>
                </DialogHeader>
                <form class="space-y-4" @submit.prevent="submitBackfill">
                    <div class="grid gap-1.5">
                        <Label for="bf-date">Date</Label>
                        <Input id="bf-date" v-model="backfillForm.logged_for_date" type="date" required class="min-h-11" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="bf-ex">Exercise</Label>
                        <select
                            id="bf-ex"
                            v-model.number="backfillForm.exercise_id"
                            class="min-h-11 w-full rounded-md border border-input bg-background px-3 text-sm"
                            @change="onBackfillExerciseChange"
                        >
                            <option v-for="ex in exercises" :key="ex.id" :value="ex.id">
                                {{ ex.name }} ({{ exerciseTypeLabel(ex.type) }})
                            </option>
                        </select>
                    </div>

                    <div v-if="backfillExercise?.laterality === 'unilateral'" class="grid gap-1.5">
                        <Label>Side</Label>
                        <div class="grid grid-cols-2 gap-2">
                            <Button
                                type="button"
                                class="min-h-11"
                                :variant="backfillForm.side === 'left' ? 'default' : 'outline'"
                                @click="backfillForm.side = 'left'"
                            >
                                Left
                            </Button>
                            <Button
                                type="button"
                                class="min-h-11"
                                :variant="backfillForm.side === 'right' ? 'default' : 'outline'"
                                @click="backfillForm.side = 'right'"
                            >
                                Right
                            </Button>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div v-if="backfillExercise && isTimedType(backfillExercise.type)" class="grid gap-1.5">
                            <Label for="bf-dur">Duration (sec)</Label>
                            <Input id="bf-dur" v-model.number="backfillForm.duration_seconds" type="number" min="1" class="min-h-11" />
                        </div>
                        <div v-else class="grid gap-1.5">
                            <Label for="bf-reps">Reps</Label>
                            <Input id="bf-reps" v-model.number="backfillForm.reps" type="number" min="1" class="min-h-11" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="bf-weight">Weight (kg)</Label>
                            <Input id="bf-weight" v-model.number="backfillForm.weight_kg" type="number" min="0" step="0.5" class="min-h-11" />
                        </div>
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="outline" class="min-h-11" @click="backfillOpen = false">Cancel</Button>
                        <Button type="submit" class="min-h-11 bg-emerald-600 text-white hover:bg-emerald-700" :disabled="backfillForm.processing">
                            Log Past Set
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Backfill Confirmation Dialog -->
        <Dialog :open="backfillConfirmOpen" @update:open="backfillConfirmOpen = $event">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Confirm Backfill Set</DialogTitle>
                    <DialogDescription v-if="backfillExercise">
                        Log
                        <strong>
                            {{ isTimedType(backfillExercise.type) ? formatDuration(backfillForm.duration_seconds) : `${backfillForm.reps} reps` }}
                        </strong>
                        · <strong>{{ formatWeight(backfillForm.weight_kg) }}</strong>
                        for <strong>{{ backfillExercise.name }}</strong>
                        on <strong>{{ backfillForm.logged_for_date }}</strong>?
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button type="button" variant="outline" @click="backfillConfirmOpen = false">Cancel</Button>
                    <Button
                        type="button"
                        class="bg-emerald-600 text-white hover:bg-emerald-700"
                        :disabled="backfillForm.processing"
                        @click="confirmBackfill"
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
