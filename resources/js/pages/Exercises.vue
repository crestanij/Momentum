<script setup lang="ts">
import ExerciseGuideDialog from '@/components/ExerciseGuideDialog.vue';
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
import { resolveExerciseGuide, type ExerciseGuide } from '@/data/exerciseGuides';
import AppLayout from '@/layouts/AppLayout.vue';
import { exerciseTypeLabel, formatDuration, formatPbDate, formatWeight, isTimedType } from '@/lib/momentum';
import type { BreadcrumbItem, ExerciseSummary, ExerciseType, Laterality } from '@/types';
import ExerciseController from '@actions/App/Http/Controllers/ExerciseController';
import { exportMethod as exercisesExport, importMethod as exercisesImport, index as exercisesIndex } from '@routes/exercises/index';
import { preview as exercisesImportPreview } from '@routes/exercises/import/index';
import { index as statsIndex } from '@routes/stats/index';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Archive, ArchiveRestore, BarChart3, BookOpen, Download, Dumbbell, FileUp, Pencil, Plus, Search, Trash2, Trophy } from '@lucide/vue';
import { computed, ref } from 'vue';

const props = defineProps<{
    exercises: ExerciseSummary[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Exercises', href: exercisesIndex.url() }];

const searchQuery = ref('');
const typeFilter = ref<'all' | ExerciseType>('all');
const showArchived = ref(false);
const modalOpen = ref(false);
const editingExercise = ref<ExerciseSummary | null>(null);
const guideModalOpen = ref(false);
const guideExercise = ref<ExerciseSummary | null>(null);
const guideData = ref<ExerciseGuide | null>(null);

const guideByExerciseId = computed(() => {
    const map = new Map<number, ExerciseGuide>();
    for (const ex of props.exercises) {
        const match = resolveExerciseGuide(ex);
        if (match) {
            map.set(ex.id, match);
        }
    }
    return map;
});

function getGuide(ex: ExerciseSummary): ExerciseGuide | null {
    return guideByExerciseId.value.get(ex.id) ?? null;
}

function openGuide(ex: ExerciseSummary) {
    const match = getGuide(ex);
    if (!match) return;
    guideExercise.value = ex;
    guideData.value = match;
    guideModalOpen.value = true;
}

const form = useForm({
    name: '',
    type: 'reps' as ExerciseType,
    laterality: 'bilateral' as Laterality,
    default_weight_kg: 0,
    target_duration_seconds: '' as string | number,
    notes: '',
});

const isTimedForm = computed(() => isTimedType(form.type));
const matchedFormGuide = computed(() =>
    resolveExerciseGuide({
        name: form.name,
        type: form.type,
        laterality: form.laterality,
        default_weight_kg: Number(form.default_weight_kg) || 0,
    }),
);
const parsedTargetDuration = computed(() => {
    if (form.target_duration_seconds === '') return null;
    const n = Number(form.target_duration_seconds);
    return Number.isFinite(n) && n > 0 ? Math.round(n) : null;
});

function openCreate() {
    editingExercise.value = null;
    form.reset();
    form.type = 'reps';
    form.laterality = 'bilateral';
    form.default_weight_kg = 0;
    form.target_duration_seconds = '';
    form.notes = '';
    modalOpen.value = true;
}

function openEdit(ex: ExerciseSummary) {
    editingExercise.value = ex;
    form.name = ex.name;
    form.type = ex.type;
    form.laterality = ex.laterality;
    form.default_weight_kg = ex.default_weight_kg ?? 0;
    form.target_duration_seconds = ex.target_duration_seconds ?? '';
    form.notes = ex.notes ?? '';
    modalOpen.value = true;
}

function submitForm() {
    const transformed = form.transform((data) => ({
        ...data,
        target_duration_seconds:
            isTimedType(data.type) && data.target_duration_seconds !== ''
                ? Number(data.target_duration_seconds)
                : null,
    }));

    if (editingExercise.value) {
        transformed.patch(ExerciseController.update.url(editingExercise.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    } else {
        transformed.post(ExerciseController.store.url(), {
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
                form.reset();
            },
        });
    }
}

function toggleArchive(ex: ExerciseSummary) {
    router.patch(
        ExerciseController.update.url(ex.id),
        {
            name: ex.name,
            type: ex.type,
            laterality: ex.laterality,
            default_weight_kg: ex.default_weight_kg,
            target_duration_seconds: ex.target_duration_seconds ?? null,
            notes: ex.notes,
            is_archived: !ex.is_archived,
        },
        { preserveScroll: true },
    );
}

function deleteExercise(ex: ExerciseSummary) {
    if (!window.confirm(`Delete "${ex.name}" and all of its logged sets?`)) return;
    router.delete(ExerciseController.destroy.url(ex.id), { preserveScroll: true });
}

// Library JSON Import
const importModalOpen = ref(false);
const importFile = ref<File | null>(null);
const importPreview = ref<{ exercises_created: number; exercises_skipped: number } | null>(null);
const importPreviewError = ref<string | null>(null);
const importPreviewLoading = ref(false);
const importingLibrary = ref(false);

function openImportModal() {
    importFile.value = null;
    importPreview.value = null;
    importPreviewError.value = null;
    importModalOpen.value = true;
}

async function onImportFileSelected(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    importFile.value = file;
    importPreview.value = null;
    importPreviewError.value = null;
    if (!file) return;

    importPreviewLoading.value = true;
    try {
        const body = new FormData();
        body.append('file', file);
        const token = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;
        const csrfCookie = document.cookie
            .split('; ')
            .find((c) => c.startsWith('XSRF-TOKEN='))
            ?.split('=')[1];

        const res = await fetch(exercisesImportPreview.url(), {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                ...(token ? { 'X-CSRF-TOKEN': token } : {}),
                ...(csrfCookie ? { 'X-XSRF-TOKEN': decodeURIComponent(csrfCookie) } : {}),
            },
            body,
        });

        const json = await res.json().catch(() => null);
        if (!res.ok || !json?.summary) {
            importPreviewError.value = json?.message ?? 'Could not parse JSON file. Expected a Momentum exercise library export.';
            return;
        }
        importPreview.value = json.summary;
    } catch {
        importPreviewError.value = 'Failed to preview exercise library file.';
    } finally {
        importPreviewLoading.value = false;
    }
}

function confirmLibraryImport() {
    if (!importFile.value) return;
    importingLibrary.value = true;
    router.post(
        exercisesImport.url(),
        { file: importFile.value },
        {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                importModalOpen.value = false;
                importFile.value = null;
                importPreview.value = null;
            },
            onFinish: () => {
                importingLibrary.value = false;
            },
        },
    );
}

const filteredExercises = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return props.exercises.filter((ex) => {
        if (!showArchived.value && ex.is_archived) return false;
        if (typeFilter.value !== 'all' && ex.type !== typeFilter.value) return false;
        if (q && !ex.name.toLowerCase().includes(q)) return false;
        return true;
    });
});
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Exercise Library" />

        <div class="mx-auto flex w-full max-w-5xl flex-col gap-5 p-4 md:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Exercise Library</h1>
                    <p class="text-sm text-muted-foreground">
                        Define strength reps, timed holds, and stretches — with Both Sides or independent Left &amp; Right tracking.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <Button variant="outline" class="min-h-11" as-child>
                        <a :href="exercisesExport.url()">
                            <Download class="mr-2 size-4" />
                            Export JSON
                        </a>
                    </Button>
                    <Button variant="outline" class="min-h-11" @click="openImportModal">
                        <FileUp class="mr-2 size-4" />
                        Import JSON
                    </Button>
                    <Button class="min-h-11 bg-emerald-600 text-white hover:bg-emerald-700" @click="openCreate">
                        <Plus class="mr-2 size-4" />
                        New Exercise
                    </Button>
                </div>
            </div>

            <!-- Filters -->
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="relative flex-1">
                    <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input v-model="searchQuery" placeholder="Search library..." class="min-h-11 pl-9" />
                </div>
                <div class="flex flex-wrap items-center gap-1.5">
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
                    <Button
                        size="sm"
                        class="min-h-10"
                        :variant="showArchived ? 'secondary' : 'ghost'"
                        @click="showArchived = !showArchived"
                    >
                        {{ showArchived ? 'Hide Archived' : 'Show Archived' }}
                    </Button>
                </div>
            </div>

            <!-- Empty State -->
            <div v-if="filteredExercises.length === 0" class="rounded-xl border border-dashed border-border p-10 text-center">
                <Dumbbell class="mx-auto size-10 text-muted-foreground/60" />
                <h2 class="mt-3 text-base font-semibold">No exercises yet</h2>
                <p class="mt-1 text-sm text-muted-foreground">Create your first exercise (e.g., Squats, Plank, or Hip Flexor Stretch).</p>
                <Button class="mt-4 min-h-11" @click="openCreate">
                    <Plus class="mr-2 size-4" />
                    Create Exercise
                </Button>
            </div>

            <!-- Library Grid -->
            <div v-else class="grid gap-3 md:grid-cols-2">
                <Card v-for="ex in filteredExercises" :key="ex.id" :class="ex.is_archived ? 'opacity-65' : ''">
                    <CardHeader class="pb-2">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <CardTitle class="text-base">{{ ex.name }}</CardTitle>
                                <div class="mt-1.5 flex flex-wrap gap-1.5">
                                    <Badge variant="secondary">{{ exerciseTypeLabel(ex.type) }}</Badge>
                                    <Badge variant="outline">
                                        {{ ex.laterality === 'unilateral' ? 'Unilateral (L & R)' : 'Both Sides Together' }}
                                    </Badge>
                                    <Badge variant="outline">Default: {{ formatWeight(ex.default_weight_kg) }}</Badge>
                                    <Badge v-if="isTimedType(ex.type) && ex.target_duration_seconds" variant="outline">
                                        Target: {{ formatDuration(ex.target_duration_seconds) }}
                                    </Badge>
                                    <Badge v-if="ex.is_archived" variant="destructive">Archived</Badge>
                                </div>
                            </div>
                        </div>
                        <CardDescription v-if="ex.notes" class="mt-2 line-clamp-2 text-xs">{{ ex.notes }}</CardDescription>
                    </CardHeader>

                    <CardContent class="space-y-3">
                        <div class="flex flex-wrap gap-1.5 text-xs">
                            <template v-if="ex.laterality === 'unilateral'">
                                <span
                                    v-if="ex.pbs?.left?.headline_label"
                                    class="inline-flex items-center gap-1 rounded-full bg-amber-500/12 px-2.5 py-1 font-medium text-amber-700 dark:text-amber-300"
                                >
                                    <Trophy class="size-3" /> L PB: {{ ex.pbs.left.headline_label }}
                                    <span v-if="formatPbDate(ex.pbs.left.headline_date)" class="opacity-75">
                                        · {{ formatPbDate(ex.pbs.left.headline_date) }}
                                    </span>
                                </span>
                                <span
                                    v-if="ex.pbs?.right?.headline_label"
                                    class="inline-flex items-center gap-1 rounded-full bg-amber-500/12 px-2.5 py-1 font-medium text-amber-700 dark:text-amber-300"
                                >
                                    <Trophy class="size-3" /> R PB: {{ ex.pbs.right.headline_label }}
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
                            <span class="inline-flex items-center rounded-full bg-muted px-2.5 py-1 text-muted-foreground">
                                {{ ex.logs_count ?? 0 }} logged sets
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <Button v-if="getGuide(ex)" variant="outline" size="sm" class="min-h-10" @click="openGuide(ex)">
                                <BookOpen class="mr-1.5 size-3.5" />
                                Guide
                            </Button>
                            <Button variant="outline" size="sm" as-child class="min-h-10">
                                <Link :href="statsIndex.url({ query: { exercise_id: ex.id } })">
                                    <BarChart3 class="mr-1.5 size-3.5" />
                                    Stats
                                </Link>
                            </Button>
                            <Button variant="outline" size="sm" class="min-h-10" @click="openEdit(ex)">
                                <Pencil class="mr-1.5 size-3.5" />
                                Edit
                            </Button>
                            <Button variant="ghost" size="sm" class="min-h-10" @click="toggleArchive(ex)">
                                <ArchiveRestore v-if="ex.is_archived" class="mr-1.5 size-3.5" />
                                <Archive v-else class="mr-1.5 size-3.5" />
                                {{ ex.is_archived ? 'Restore' : 'Archive' }}
                            </Button>
                            <Button variant="ghost" size="sm" class="min-h-10 text-destructive hover:text-destructive" @click="deleteExercise(ex)">
                                <Trash2 class="size-3.5" />
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>

        <!-- Create / Edit Dialog -->
        <Dialog v-model:open="modalOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{{ editingExercise ? 'Edit Exercise' : 'New Exercise' }}</DialogTitle>
                    <DialogDescription>Choose exercise type and whether Left &amp; Right are logged independently.</DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitForm">
                    <div class="grid gap-1.5">
                        <Label for="ex-name">Exercise Name</Label>
                        <Input id="ex-name" v-model="form.name" required placeholder="e.g., Bulgarian Split Squat" class="min-h-11" />
                        <p v-if="matchedFormGuide" class="text-xs font-medium text-emerald-600 dark:text-emerald-400">
                            ✓ Animated form guide matched: {{ matchedFormGuide.title }}
                        </p>
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label>Exercise Type</Label>
                        <div class="grid grid-cols-3 gap-2">
                            <Button
                                v-for="t in [
                                    { value: 'reps', label: 'Reps' },
                                    { value: 'timed_hold', label: 'Timed Hold' },
                                    { value: 'stretch', label: 'Stretch' },
                                ] as const"
                                :key="t.value"
                                type="button"
                                class="min-h-11"
                                :variant="form.type === t.value ? 'default' : 'outline'"
                                @click="form.type = t.value"
                            >
                                {{ t.label }}
                            </Button>
                        </div>
                        <InputError :message="form.errors.type" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label>Side Mode</Label>
                        <div class="grid grid-cols-2 gap-2">
                            <Button
                                type="button"
                                class="min-h-11"
                                :variant="form.laterality === 'bilateral' ? 'default' : 'outline'"
                                @click="form.laterality = 'bilateral'"
                            >
                                Both Sides Together
                            </Button>
                            <Button
                                type="button"
                                class="min-h-11"
                                :variant="form.laterality === 'unilateral' ? 'default' : 'outline'"
                                @click="form.laterality = 'unilateral'"
                            >
                                Unilateral (L &amp; R)
                            </Button>
                        </div>
                        <InputError :message="form.errors.laterality" />
                    </div>

                    <div v-if="isTimedForm" class="grid gap-1.5">
                        <div class="flex items-center justify-between">
                            <Label for="ex-duration">Target Duration (seconds — optional)</Label>
                            <span
                                v-if="parsedTargetDuration !== null"
                                class="text-xs font-medium text-muted-foreground tabular-nums"
                            >
                                {{ formatDuration(parsedTargetDuration) }}
                            </span>
                        </div>
                        <Input
                            id="ex-duration"
                            v-model="form.target_duration_seconds"
                            type="number"
                            min="1"
                            max="7200"
                            placeholder="e.g., 45"
                            class="min-h-11"
                        />
                        <InputError :message="form.errors.target_duration_seconds" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="ex-weight">Default Weight (kg — 0 = Bodyweight)</Label>
                        <Input
                            id="ex-weight"
                            v-model.number="form.default_weight_kg"
                            type="number"
                            min="0"
                            step="0.5"
                            class="min-h-11"
                        />
                        <InputError :message="form.errors.default_weight_kg" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="ex-notes">Notes / Form Cues (optional)</Label>
                        <Input id="ex-notes" v-model="form.notes" placeholder="Tempo, setup cue, etc." class="min-h-11" />
                        <InputError :message="form.errors.notes" />
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="outline" class="min-h-11" @click="modalOpen = false">Cancel</Button>
                        <Button type="submit" class="min-h-11 bg-emerald-600 text-white hover:bg-emerald-700" :disabled="form.processing">
                            {{ editingExercise ? 'Save Changes' : 'Create Exercise' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Import Exercise Library Dialog -->
        <Dialog :open="importModalOpen" @update:open="importModalOpen = $event">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Import Exercise Library (JSON)</DialogTitle>
                    <DialogDescription>
                        Upload a Momentum exercise library JSON file. Exercises that already exist in your library (matching by name) will be skipped.
                    </DialogDescription>
                </DialogHeader>

                <div class="space-y-4 py-2">
                    <input
                        type="file"
                        accept=".json,application/json"
                        class="block w-full text-sm file:mr-3 file:rounded-md file:border-0 file:bg-emerald-600 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-emerald-700"
                        @change="onImportFileSelected"
                    />

                    <p v-if="importPreviewLoading" class="text-xs text-muted-foreground">Analyzing JSON file...</p>
                    <p v-if="importPreviewError" class="text-xs font-medium text-destructive">{{ importPreviewError }}</p>

                    <div
                        v-if="importPreview"
                        class="rounded-lg border border-emerald-500/30 bg-emerald-500/10 p-3 text-sm"
                    >
                        <div class="font-medium text-emerald-700 dark:text-emerald-300">Ready to import</div>
                        <p class="mt-1 text-xs text-muted-foreground">
                            <strong>{{ importPreview.exercises_created }}</strong> new
                            {{ importPreview.exercises_created === 1 ? 'exercise' : 'exercises' }} will be added,
                            <strong>{{ importPreview.exercises_skipped }}</strong> existing will be skipped.
                        </p>
                    </div>
                </div>

                <DialogFooter>
                    <Button type="button" variant="outline" @click="importModalOpen = false">Cancel</Button>
                    <Button
                        type="button"
                        class="bg-emerald-600 text-white hover:bg-emerald-700"
                        :disabled="!importPreview || importingLibrary || importPreview.exercises_created === 0"
                        @click="confirmLibraryImport"
                    >
                        {{ importingLibrary ? 'Importing...' : 'Import Exercises' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
        <!-- Exercise Form Guide Dialog -->
        <ExerciseGuideDialog
            v-model:open="guideModalOpen"
            :exercise="guideExercise"
            :guide="guideData"
        />
    </AppLayout>
</template>
