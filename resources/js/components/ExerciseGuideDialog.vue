<script setup lang="ts">
import ExerciseDemoCanvas from '@/components/ExerciseDemoCanvas.vue';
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
import type { ExerciseGuide } from '@/data/exerciseGuides';
import { exerciseTypeLabel } from '@/lib/momentum';
import type { ExerciseSummary } from '@/types';
import { AlertTriangle, CheckCircle2, Wind } from '@lucide/vue';

defineProps<{
    open: boolean;
    exercise: ExerciseSummary | null;
    guide: ExerciseGuide | null;
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
}>();
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-xl">
            <template v-if="exercise && guide">
                <DialogHeader>
                    <DialogTitle class="text-lg">{{ exercise.name }}</DialogTitle>
                    <DialogDescription class="sr-only">Animated form guide and coaching tips for {{ exercise.name }}</DialogDescription>
                    <div class="flex flex-wrap items-center gap-1.5 pt-1">
                        <Badge variant="secondary">{{ exerciseTypeLabel(exercise.type) }}</Badge>
                        <Badge variant="outline">
                            {{ exercise.laterality === 'unilateral' ? 'Unilateral (L & R)' : 'Both Sides Together' }}
                        </Badge>
                        <Badge variant="outline">{{ guide.muscles }}</Badge>
                    </div>
                </DialogHeader>

                <div class="space-y-4">
                    <ExerciseDemoCanvas
                        :pose="guide.pose"
                        :muscles="guide.muscles"
                        :exercise-id="guide.id"
                    />

                    <!-- Setup -->
                    <div class="rounded-lg border border-border bg-muted/35 p-3 text-sm">
                        <div class="text-xs font-semibold tracking-wide text-muted-foreground uppercase">Setup</div>
                        <p class="mt-1 leading-relaxed text-foreground">{{ guide.setup }}</p>
                    </div>

                    <!-- Form Tips -->
                    <div class="space-y-2">
                        <div class="text-xs font-semibold tracking-wide text-muted-foreground uppercase">Form Tips</div>
                        <ul class="space-y-2 text-sm">
                            <li v-for="(tip, idx) in guide.tips" :key="idx" class="flex items-start gap-2">
                                <CheckCircle2 class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                <span class="leading-snug text-foreground">{{ tip }}</span>
                            </li>
                        </ul>
                    </div>

                    <!-- Common Mistake & Breathing -->
                    <div class="grid gap-2.5 sm:grid-cols-2">
                        <div class="rounded-lg border border-amber-500/30 bg-amber-500/8 p-3 text-xs">
                            <div class="flex items-center gap-1.5 font-semibold text-amber-700 dark:text-amber-300">
                                <AlertTriangle class="size-3.5 shrink-0" />
                                Watch Out
                            </div>
                            <p class="mt-1 leading-relaxed text-foreground/90">{{ guide.mistake }}</p>
                        </div>

                        <div class="rounded-lg border border-border bg-muted/35 p-3 text-xs">
                            <div class="flex items-center gap-1.5 font-semibold text-foreground">
                                <Wind class="size-3.5 shrink-0 text-muted-foreground" />
                                Breathing
                            </div>
                            <p class="mt-1 leading-relaxed text-muted-foreground">{{ guide.breathing }}</p>
                        </div>
                    </div>

                    <!-- User's Own Saved Notes -->
                    <div v-if="exercise.notes" class="rounded-lg border border-border bg-card p-3 text-xs">
                        <div class="font-semibold text-muted-foreground uppercase">Your Notes</div>
                        <p class="mt-1 leading-relaxed text-foreground">{{ exercise.notes }}</p>
                    </div>
                </div>

                <DialogFooter>
                    <Button type="button" variant="outline" class="min-h-11" @click="emit('update:open', false)">
                        Close
                    </Button>
                </DialogFooter>
            </template>
        </DialogContent>
    </Dialog>
</template>
