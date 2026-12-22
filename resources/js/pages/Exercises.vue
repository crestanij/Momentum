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
import { exerciseTypeLabel, formatDuration, formatWeight, isTimedType } from '@/lib/momentum';
import type { BreadcrumbItem, ExerciseSummary, ExerciseType, Laterality } from '@/types';
import ExerciseController from '@actions/App/Http/Controllers/ExerciseController';
import { index as exercisesIndex } from '@routes/exercises/index';
import { index as statsIndex } from '@routes/stats/index';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Archive, ArchiveRestore, BarChart3, Dumbbell, Pencil, Plus, Search, Trash2, Trophy } from '@lucide/vue';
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

const form = useForm({
    name: '',
    type: 'reps' as ExerciseType,
    laterality: 'bilateral' as Laterality,
    default_weight_kg: 0,
    target_duration_seconds: '' as string | number,
    notes: '',
});

const isTimedForm = computed(() => isTimedType(form.type));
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
                <Button class="min-h-11 bg-emerald-600 text-white hover:bg-emerald-700" @click="openCreate">
                    <Plus class="mr-2 size-4" />
                    New Exercise
                </Button>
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
                                </span>
                                <span
                                    v-if="ex.pbs?.right?.headline_label"
                                    class="inline-flex items-center gap-1 rounded-full bg-amber-500/12 px-2.5 py-1 font-medium text-amber-700 dark:text-amber-300"
                                >
                                    <Trophy class="size-3" /> R PB: {{ ex.pbs.right.headline_label }}
                                </span>
                            </template>
                            <span
                                v-else-if="ex.pbs?.both?.headline_label"
                                class="inline-flex items-center gap-1 rounded-full bg-amber-500/12 px-2.5 py-1 font-medium text-amber-700 dark:text-amber-300"
                            >
                                <Trophy class="size-3" /> PB: {{ ex.pbs.both.headline_label }}
                            </span>
                            <span class="inline-flex items-center rounded-full bg-muted px-2.5 py-1 text-muted-foreground">
                                {{ ex.logs_count ?? 0 }} logged sets
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 pt-1">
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
    </AppLayout>
</template>
