<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AdminLayout from '@/layouts/admin/Layout.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, ExerciseType, Laterality, SharedData } from '@/types';
import LegacyImportController from '@actions/App/Http/Controllers/Admin/LegacyImportController';
import { index as adminLegacyImportIndex } from '@routes/admin/legacy-import/index';
import { index as adminUsersIndex } from '@routes/admin/users/index';
import { index as historyIndex } from '@routes/history/index';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    CheckCircle2,
    FileSpreadsheet,
    FileUp,
    Loader2,
    RefreshCw,
    Sparkles,
    UploadCloud,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';

interface TargetUserExercise {
    id: number;
    name: string;
    type: ExerciseType;
    laterality: Laterality;
    is_archived: boolean;
}

interface TargetUserOption {
    id: number;
    name: string;
    email: string;
    is_admin: boolean;
    exercises_count: number;
    workout_logs_count: number;
    exercises: TargetUserExercise[];
}

interface AnalyzedExercise {
    legacy_name: string;
    set_count: number;
    duplicate_count: number;
    session_count: number;
    first_date: string | null;
    last_date: string | null;
    sides_seen: string[];
    inferred_type: ExerciseType;
    inferred_laterality: Laterality;
    default_weight_kg: number;
    match_kind: 'exact' | 'fuzzy' | 'none';
    suggested_action: 'map' | 'create' | 'skip';
    suggested_exercise_id: number | null;
    suggested_new_name: string;
    warnings: string[];
}

interface AnalysisPayload {
    stats: {
        total_rows: number;
        empty_rows_skipped: number;
        zero_sets_skipped: number;
        total_sets: number;
        estimated_duplicates: number;
        estimated_new_sets: number;
        distinct_exercises: number;
        first_date: string | null;
        last_date: string | null;
    };
    exercises: AnalyzedExercise[];
    warnings: string[];
}

interface ExerciseMappingRow {
    legacy_name: string;
    set_count: number;
    duplicate_count: number;
    session_count: number;
    sides_seen: string[];
    inferred_type: ExerciseType;
    inferred_laterality: Laterality;
    match_kind: 'exact' | 'fuzzy' | 'none';
    action: 'map' | 'create' | 'skip';
    target_exercise_id: number | null;
    new_name: string;
    new_type: ExerciseType;
    new_laterality: Laterality;
    new_is_archived: boolean;
    default_weight_kg: number;
}

interface ImportResultSummary {
    exercises_created: number;
    exercises_mapped: number;
    exercises_skipped: number;
    logs_imported: number;
    logs_skipped: number;
    zero_sets_skipped: number;
    empty_rows_skipped: number;
}

const props = defineProps<{
    users: TargetUserOption[];
}>();

const page = usePage<SharedData>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin', href: adminUsersIndex.url() },
    { title: 'Legacy Import', href: adminLegacyImportIndex.url() },
];

const targetUserId = ref<number>(
    props.users.find((u) => u.id === page.props.auth.user.id)?.id ?? props.users[0]?.id ?? 0,
);

const selectedTargetUser = computed(
    () => props.users.find((u) => u.id === Number(targetUserId.value)) ?? null,
);

const stagedToken = ref<string | null>(null);
const uploadedFilename = ref<string | null>(null);
const availableSheets = ref<string[]>([]);
const selectedSheet = ref<string>('');
const analysis = ref<AnalysisPayload | null>(null);
const mappingRows = ref<ExerciseMappingRow[]>([]);

const loading = ref(false);
const executing = ref(false);
const errorMessage = ref<string | null>(null);
const importResult = ref<{ summary: ImportResultSummary; target_user: { id: number; name: string; email: string } } | null>(null);

function csrfHeaders(): Record<string, string> {
    const token = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;
    const csrfCookie = document.cookie
        .split('; ')
        .find((c) => c.startsWith('XSRF-TOKEN='))
        ?.split('=')[1];

    return {
        Accept: 'application/json',
        ...(token ? { 'X-CSRF-TOKEN': token } : {}),
        ...(csrfCookie ? { 'X-XSRF-TOKEN': decodeURIComponent(csrfCookie) } : {}),
    };
}

function hydrateMappings(data: AnalysisPayload) {
    analysis.value = data;
    mappingRows.value = data.exercises.map((ex) => ({
        legacy_name: ex.legacy_name,
        set_count: ex.set_count,
        duplicate_count: ex.duplicate_count,
        session_count: ex.session_count,
        sides_seen: ex.sides_seen,
        inferred_type: ex.inferred_type,
        inferred_laterality: ex.inferred_laterality,
        match_kind: ex.match_kind,
        action: ex.suggested_action,
        target_exercise_id: ex.suggested_exercise_id,
        new_name: ex.suggested_new_name,
        new_type: ex.inferred_type,
        new_laterality: ex.inferred_laterality,
        new_is_archived: false,
        default_weight_kg: ex.default_weight_kg,
    }));
}

async function onFileSelected(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    if (!file) return;

    errorMessage.value = null;
    importResult.value = null;
    loading.value = true;

    try {
        const body = new FormData();
        body.append('file', file);
        body.append('target_user_id', String(targetUserId.value));

        const res = await fetch(LegacyImportController.upload.url(), {
            method: 'POST',
            headers: csrfHeaders(),
            body,
        });

        const json = await res.json();
        if (!res.ok) {
            errorMessage.value = json.message ?? 'Could not read spreadsheet.';
            stagedToken.value = null;
            analysis.value = null;
            mappingRows.value = [];
            return;
        }

        stagedToken.value = json.token;
        uploadedFilename.value = json.filename;
        availableSheets.value = json.sheets;
        selectedSheet.value = json.selected_sheet;
        hydrateMappings(json.analysis);
    } catch {
        errorMessage.value = 'Failed to upload spreadsheet. Check your connection and try again.';
    } finally {
        loading.value = false;
        input.value = '';
    }
}

async function refreshPreview(sheetOverride?: string) {
    if (!stagedToken.value) return;

    const sheetToUse = sheetOverride ?? selectedSheet.value;
    errorMessage.value = null;
    importResult.value = null;
    loading.value = true;

    try {
        const res = await fetch(LegacyImportController.preview.url(), {
            method: 'POST',
            headers: {
                ...csrfHeaders(),
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                token: stagedToken.value,
                target_user_id: Number(targetUserId.value),
                sheet: sheetToUse,
            }),
        });

        const json = await res.json();
        if (!res.ok) {
            errorMessage.value = json.message ?? 'Could not analyze selected sheet.';
            return;
        }

        availableSheets.value = json.sheets;
        selectedSheet.value = json.selected_sheet;
        hydrateMappings(json.analysis);
    } catch {
        errorMessage.value = 'Failed to analyze sheet.';
    } finally {
        loading.value = false;
    }
}

watch(targetUserId, () => {
    if (stagedToken.value) {
        refreshPreview();
    }
});

function rowWarnings(row: ExerciseMappingRow): string[] {
    if (row.action !== 'map' || !row.target_exercise_id || !selectedTargetUser.value) {
        return [];
    }

    const target = selectedTargetUser.value.exercises.find((e) => e.id === Number(row.target_exercise_id));
    if (!target) return [];

    const warnings: string[] = [];
    if (target.laterality !== row.inferred_laterality) {
        warnings.push(
            `Laterality mismatch: file has ${row.sides_seen.join('/')} sets, but "${target.name}" is ${target.laterality}.`,
        );
    }
    const targetIsTimed = target.type === 'timed_hold' || target.type === 'stretch';
    const inferredIsTimed = row.inferred_type === 'timed_hold' || row.inferred_type === 'stretch';
    if (targetIsTimed !== inferredIsTimed) {
        warnings.push(
            `Type mismatch: file has ${inferredIsTimed ? 'timed' : 'reps'} sets, but "${target.name}" is ${target.type}.`,
        );
    }

    return warnings;
}

const activeImportCounts = computed(() => {
    let setsToProcess = 0;
    let newExercises = 0;
    let mappedExercises = 0;
    let skippedExercises = 0;
    let missingTargets = 0;

    for (const row of mappingRows.value) {
        if (row.action === 'skip') {
            skippedExercises++;
            continue;
        }
        setsToProcess += row.set_count;
        if (row.action === 'create') {
            newExercises++;
        } else if (row.action === 'map') {
            mappedExercises++;
            if (!row.target_exercise_id) {
                missingTargets++;
            }
        }
    }

    return { setsToProcess, newExercises, mappedExercises, skippedExercises, missingTargets };
});

function setAllUnmatchedTo(action: 'create' | 'skip') {
    for (const row of mappingRows.value) {
        if (row.match_kind === 'none') {
            row.action = action;
        }
    }
}

async function runImport() {
    if (!stagedToken.value || !selectedSheet.value || activeImportCounts.value.missingTargets > 0) {
        return;
    }

    executing.value = true;
    errorMessage.value = null;

    try {
        const res = await fetch(LegacyImportController.execute.url(), {
            method: 'POST',
            headers: {
                ...csrfHeaders(),
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                token: stagedToken.value,
                sheet: selectedSheet.value,
                target_user_id: Number(targetUserId.value),
                mappings: mappingRows.value.map((r) => ({
                    legacy_name: r.legacy_name,
                    action: r.action,
                    target_exercise_id: r.action === 'map' ? Number(r.target_exercise_id) : null,
                    new_name: r.action === 'create' ? r.new_name : null,
                    new_type: r.action === 'create' ? r.new_type : null,
                    new_laterality: r.action === 'create' ? r.new_laterality : null,
                    new_is_archived: r.action === 'create' ? r.new_is_archived : false,
                    default_weight_kg: r.default_weight_kg,
                })),
            }),
        });

        const json = await res.json();
        if (!res.ok) {
            errorMessage.value = json.message ?? 'Import failed.';
            return;
        }

        importResult.value = json;
        stagedToken.value = null;
        analysis.value = null;
        mappingRows.value = [];

        // Refresh Inertia props so user exercise/log counts stay up to date
        router.reload({ only: ['users'] });
    } catch {
        errorMessage.value = 'Network error while executing import.';
    } finally {
        executing.value = false;
    }
}

function resetImporter() {
    stagedToken.value = null;
    uploadedFilename.value = null;
    availableSheets.value = [];
    selectedSheet.value = '';
    analysis.value = null;
    mappingRows.value = [];
    errorMessage.value = null;
    importResult.value = null;
}

function typeLabel(type: ExerciseType): string {
    if (type === 'timed_hold') return 'Timed Hold';
    if (type === 'stretch') return 'Stretch';
    return 'Reps';
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Admin — Legacy Import" />

        <AdminLayout>
            <div class="flex flex-col gap-5">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="flex items-center gap-2">
                        <FileSpreadsheet class="size-6 text-emerald-500" />
                        <h1 class="text-2xl font-bold tracking-tight">Legacy Data Importer</h1>
                    </div>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Upload an export spreadsheet (<code class="rounded bg-muted px-1 py-0.5 text-xs">.xlsx</code> or
                        <code class="rounded bg-muted px-1 py-0.5 text-xs">.csv</code>) from the legacy Momentum build, map exercises, and safely import
                        historic sets with automatic PB recalculation.
                    </p>
                </div>

                <Button v-if="stagedToken || importResult" variant="outline" class="min-h-10" @click="resetImporter">
                    <RefreshCw class="mr-2 size-4" />
                    Start Over
                </Button>
            </div>

            <!-- Import Complete Banner -->
            <Card v-if="importResult" class="border-emerald-500/40 bg-emerald-500/5">
                <CardHeader class="pb-3">
                    <div class="flex items-center gap-2 text-emerald-600 dark:text-emerald-400">
                        <CheckCircle2 class="size-5" />
                        <CardTitle class="text-base">Legacy Import Complete</CardTitle>
                    </div>
                    <CardDescription>
                        Imported into <strong>{{ importResult.target_user.name }}</strong> ({{ importResult.target_user.email }}) and recalculated all
                        Personal Bests chronologically.
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div class="grid gap-3 sm:grid-cols-4">
                        <div class="rounded-lg border bg-background p-3">
                            <p class="text-xs text-muted-foreground">Sets Imported</p>
                            <p class="mt-1 text-2xl font-bold text-emerald-600 dark:text-emerald-400">
                                {{ importResult.summary.logs_imported }}
                            </p>
                        </div>
                        <div class="rounded-lg border bg-background p-3">
                            <p class="text-xs text-muted-foreground">Duplicates / Skipped Sets</p>
                            <p class="mt-1 text-2xl font-bold">{{ importResult.summary.logs_skipped }}</p>
                        </div>
                        <div class="rounded-lg border bg-background p-3">
                            <p class="text-xs text-muted-foreground">Exercises Created</p>
                            <p class="mt-1 text-2xl font-bold">{{ importResult.summary.exercises_created }}</p>
                        </div>
                        <div class="rounded-lg border bg-background p-3">
                            <p class="text-xs text-muted-foreground">Exercises Mapped</p>
                            <p class="mt-1 text-2xl font-bold">{{ importResult.summary.exercises_mapped }}</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <Button as-child class="bg-emerald-600 text-white hover:bg-emerald-700">
                            <Link :href="historyIndex.url()">View Workout History</Link>
                        </Button>
                        <Button variant="outline" @click="resetImporter">Import Another File</Button>
                    </div>
                </CardContent>
            </Card>

            <!-- Step 1: Target User & File Upload -->
            <Card>
                <CardHeader>
                    <CardTitle class="text-base">1. Select Target User &amp; Upload Legacy Spreadsheet</CardTitle>
                    <CardDescription>
                        Supports multi-sheet <code class="rounded bg-muted px-1 py-0.5 text-xs">.xlsx</code> workbooks (automatically skips
                        <code class="rounded bg-muted px-1 py-0.5 text-xs">sets = 0</code> rows, parses
                        <code class="rounded bg-muted px-1 py-0.5 text-xs">set_log</code> arrays and <code class="rounded bg-muted px-1 py-0.5 text-xs">M:SS</code> durations).
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label for="target-user">Target User</Label>
                            <select
                                id="target-user"
                                v-model.number="targetUserId"
                                class="flex min-h-11 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                            >
                                <option v-for="user in users" :key="user.id" :value="user.id">
                                    {{ user.name }} ({{ user.email }}) — {{ user.exercises_count }} exercises, {{ user.workout_logs_count }} logs
                                </option>
                            </select>
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="legacy-file">Legacy Export File (.xlsx or .csv)</Label>
                            <div class="flex items-center gap-2">
                                <label
                                    for="legacy-file"
                                    class="flex min-h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-md border border-dashed border-border bg-muted/30 px-4 py-2 text-sm font-medium transition-colors hover:bg-muted/60"
                                >
                                    <UploadCloud class="size-4 text-emerald-500" />
                                    <span>{{ uploadedFilename ? `Replace: ${uploadedFilename}` : 'Choose .xlsx or .csv file' }}</span>
                                </label>
                                <input
                                    id="legacy-file"
                                    type="file"
                                    accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv"
                                    class="hidden"
                                    @change="onFileSelected"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Sheet Picker (shown when workbook has multiple sheets) -->
                    <div v-if="availableSheets.length > 1" class="flex flex-wrap items-center gap-2 rounded-lg bg-muted/40 p-3">
                        <span class="text-xs font-medium text-muted-foreground">Worksheet:</span>
                        <Button
                            v-for="sheetName in availableSheets"
                            :key="sheetName"
                            type="button"
                            size="sm"
                            :variant="selectedSheet === sheetName ? 'default' : 'outline'"
                            :disabled="loading"
                            @click="refreshPreview(sheetName)"
                        >
                            {{ sheetName }}
                        </Button>
                    </div>

                    <div v-if="loading" class="flex items-center gap-2 text-sm text-muted-foreground">
                        <Loader2 class="size-4 animate-spin" />
                        Analyzing spreadsheet...
                    </div>

                    <div
                        v-if="errorMessage"
                        class="flex items-start gap-2 rounded-lg border border-destructive/40 bg-destructive/10 p-3 text-sm text-destructive"
                    >
                        <AlertTriangle class="mt-0.5 size-4 shrink-0" />
                        <span>{{ errorMessage }}</span>
                    </div>
                </CardContent>
            </Card>

            <!-- Step 2: Preview Summary & Exercise Mapping -->
            <template v-if="analysis">
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <Card>
                        <CardContent class="pt-4">
                            <p class="text-xs text-muted-foreground">Valid Sets Found</p>
                            <p class="mt-1 text-2xl font-bold text-emerald-600 dark:text-emerald-400">
                                {{ analysis.stats.total_sets }}
                            </p>
                            <p class="text-[11px] text-muted-foreground">from {{ analysis.stats.total_rows }} rows</p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent class="pt-4">
                            <p class="text-xs text-muted-foreground">Est. New Sets</p>
                            <p class="mt-1 text-2xl font-bold">{{ analysis.stats.estimated_new_sets }}</p>
                            <p class="text-[11px] text-muted-foreground">{{ analysis.stats.estimated_duplicates }} already imported</p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent class="pt-4">
                            <p class="text-xs text-muted-foreground">Distinct Exercises</p>
                            <p class="mt-1 text-2xl font-bold">{{ analysis.stats.distinct_exercises }}</p>
                            <p class="text-[11px] text-muted-foreground">with logged sets</p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent class="pt-4">
                            <p class="text-xs text-muted-foreground">Empty / Zero Skipped</p>
                            <p class="mt-1 text-2xl font-bold">{{ analysis.stats.empty_rows_skipped }}</p>
                            <p class="text-[11px] text-muted-foreground">{{ analysis.stats.zero_sets_skipped }} zero-value sets ignored</p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent class="pt-4">
                            <p class="text-xs text-muted-foreground">Date Range</p>
                            <p class="mt-1 text-sm font-semibold">
                                {{ analysis.stats.first_date ?? '—' }}
                            </p>
                            <p class="text-xs text-muted-foreground">to {{ analysis.stats.last_date ?? '—' }}</p>
                        </CardContent>
                    </Card>
                </div>

                <!-- File-level warnings -->
                <div
                    v-if="analysis.warnings.length > 0"
                    class="rounded-lg border border-amber-500/40 bg-amber-500/10 p-3 text-xs text-amber-800 dark:text-amber-300 space-y-1"
                >
                    <div class="flex items-center gap-1.5 font-semibold">
                        <AlertTriangle class="size-4" />
                        <span>Parsing Notes</span>
                    </div>
                    <ul class="list-disc pl-5 space-y-0.5">
                        <li v-for="(warn, idx) in analysis.warnings" :key="idx">{{ warn }}</li>
                    </ul>
                </div>

                <!-- Exercise Mapping Card -->
                <Card>
                    <CardHeader>
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <CardTitle class="text-base">2. Review &amp; Map Exercises</CardTitle>
                                <CardDescription>
                                    Map each legacy exercise to an existing Momentum exercise for
                                    <strong>{{ selectedTargetUser?.name }}</strong>, auto-create it, or skip it.
                                </CardDescription>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <Button type="button" size="sm" variant="outline" @click="setAllUnmatchedTo('create')">
                                    Create All Unmatched
                                </Button>
                                <Button type="button" size="sm" variant="outline" @click="setAllUnmatchedTo('skip')">
                                    Skip All Unmatched
                                </Button>
                            </div>
                        </div>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <div
                            v-for="row in mappingRows"
                            :key="row.legacy_name"
                            class="rounded-lg border p-3.5 transition-colors"
                            :class="row.action === 'skip' ? 'bg-muted/30 opacity-70' : 'bg-card'"
                        >
                            <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                                <!-- Legacy Exercise Info -->
                                <div class="min-w-0 flex-1 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-semibold">{{ row.legacy_name }}</span>
                                        <Badge variant="secondary" class="text-[11px]">
                                            {{ row.set_count }} {{ row.set_count === 1 ? 'set' : 'sets' }}
                                        </Badge>
                                        <Badge variant="outline" class="text-[11px]">
                                            {{ typeLabel(row.inferred_type) }} · {{ row.inferred_laterality }}
                                        </Badge>
                                        <Badge
                                            v-if="row.match_kind === 'exact'"
                                            class="bg-emerald-500/15 text-emerald-700 hover:bg-emerald-500/15 dark:text-emerald-400 text-[11px]"
                                        >
                                            Exact Match
                                        </Badge>
                                        <Badge
                                            v-else-if="row.match_kind === 'fuzzy'"
                                            class="bg-sky-500/15 text-sky-700 hover:bg-sky-500/15 dark:text-sky-400 text-[11px]"
                                        >
                                            <Sparkles class="mr-1 size-3" />
                                            Smart Match
                                        </Badge>
                                        <Badge v-else variant="outline" class="text-[11px] text-amber-600 dark:text-amber-400">
                                            New Exercise
                                        </Badge>
                                    </div>
                                    <p class="text-xs text-muted-foreground">
                                        {{ row.session_count }} {{ row.session_count === 1 ? 'day' : 'days' }} · sides: {{ row.sides_seen.join(', ') }}
                                        <span v-if="row.duplicate_count > 0"> · {{ row.duplicate_count }} already in DB</span>
                                    </p>
                                </div>

                                <!-- Action Selector -->
                                <div class="flex shrink-0 items-center gap-1.5">
                                    <Button
                                        type="button"
                                        size="sm"
                                        :variant="row.action === 'map' ? 'default' : 'outline'"
                                        :disabled="!selectedTargetUser || selectedTargetUser.exercises.length === 0"
                                        @click="row.action = 'map'"
                                    >
                                        Map Existing
                                    </Button>
                                    <Button
                                        type="button"
                                        size="sm"
                                        :variant="row.action === 'create' ? 'default' : 'outline'"
                                        @click="row.action = 'create'"
                                    >
                                        Create New
                                    </Button>
                                    <Button
                                        type="button"
                                        size="sm"
                                        :variant="row.action === 'skip' ? 'secondary' : 'outline'"
                                        @click="row.action = 'skip'"
                                    >
                                        Skip
                                    </Button>
                                </div>
                            </div>

                            <!-- Map to Existing Config -->
                            <div v-if="row.action === 'map'" class="mt-3 space-y-2 border-t pt-3">
                                <div class="grid gap-1.5 sm:max-w-md">
                                    <Label class="text-xs">Target Exercise in Momentum</Label>
                                    <select
                                        v-model.number="row.target_exercise_id"
                                        class="flex h-9 w-full rounded-md border border-input bg-background px-2.5 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                    >
                                        <option :value="null" disabled>Select an exercise...</option>
                                        <option v-for="ex in selectedTargetUser?.exercises ?? []" :key="ex.id" :value="ex.id">
                                            {{ ex.name }} ({{ typeLabel(ex.type) }}, {{ ex.laterality }}){{ ex.is_archived ? ' [Archived]' : '' }}
                                        </option>
                                    </select>
                                </div>

                                <div
                                    v-for="(w, wIdx) in rowWarnings(row)"
                                    :key="wIdx"
                                    class="flex items-center gap-1.5 text-xs text-amber-600 dark:text-amber-400"
                                >
                                    <AlertTriangle class="size-3.5 shrink-0" />
                                    <span>{{ w }}</span>
                                </div>
                            </div>

                            <!-- Create New Exercise Config -->
                            <div v-else-if="row.action === 'create'" class="mt-3 grid gap-3 border-t pt-3 sm:grid-cols-2 lg:grid-cols-4">
                                <div class="grid gap-1">
                                    <Label class="text-xs">New Exercise Name</Label>
                                    <Input v-model="row.new_name" class="h-9 text-sm" />
                                </div>

                                <div class="grid gap-1">
                                    <Label class="text-xs">Type</Label>
                                    <select
                                        v-model="row.new_type"
                                        class="flex h-9 w-full rounded-md border border-input bg-background px-2.5 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                    >
                                        <option value="reps">Reps</option>
                                        <option value="timed_hold">Timed Hold</option>
                                        <option value="stretch">Stretch</option>
                                    </select>
                                </div>

                                <div class="grid gap-1">
                                    <Label class="text-xs">Laterality</Label>
                                    <select
                                        v-model="row.new_laterality"
                                        class="flex h-9 w-full rounded-md border border-input bg-background px-2.5 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                    >
                                        <option value="bilateral">Bilateral</option>
                                        <option value="unilateral">Unilateral</option>
                                    </select>
                                </div>

                                <div class="flex items-end pb-1.5">
                                    <label class="flex cursor-pointer items-center gap-2 text-xs font-medium">
                                        <input v-model="row.new_is_archived" type="checkbox" class="size-4 rounded border-input accent-emerald-600" />
                                        Import as archived
                                    </label>
                                </div>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Step 3: Execute Bar -->
                <Card class="border-emerald-500/30">
                    <CardContent class="flex flex-col gap-3 pt-6 sm:flex-row sm:items-center sm:justify-between">
                        <div class="space-y-0.5 text-sm">
                            <p class="font-semibold">
                                Ready to import {{ activeImportCounts.setsToProcess }} sets into {{ selectedTargetUser?.name }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{ activeImportCounts.newExercises }} new exercises · {{ activeImportCounts.mappedExercises }} mapped ·
                                {{ activeImportCounts.skippedExercises }} skipped · Duplicates will be skipped automatically &amp; PBs recomputed.
                            </p>
                            <p v-if="activeImportCounts.missingTargets > 0" class="text-xs text-destructive">
                                Please choose a target exercise for all {{ activeImportCounts.missingTargets }} "Map Existing" row(s).
                            </p>
                        </div>

                        <Button
                            type="button"
                            class="min-h-11 bg-emerald-600 text-white hover:bg-emerald-700"
                            :disabled="executing || activeImportCounts.missingTargets > 0 || activeImportCounts.setsToProcess === 0"
                            @click="runImport"
                        >
                            <Loader2 v-if="executing" class="mr-2 size-4 animate-spin" />
                            <FileUp v-else class="mr-2 size-4" />
                            {{ executing ? 'Importing...' : 'Run Legacy Import' }}
                        </Button>
                    </CardContent>
                </Card>
            </template>
            </div>
        </AdminLayout>
    </AppLayout>
</template>
