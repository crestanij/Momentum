<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { useAppearance } from '@/composables/useAppearance';
import type { ArtStyle } from '@/types';
import { computed } from 'vue';

interface Props {
    class?: string;
    variant?: ArtStyle;
    compact?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    compact: false,
});

const { artStyle } = useAppearance();
const activeVariant = computed<ArtStyle>(() => props.variant ?? artStyle.value);
</script>

<template>
    <!-- Concept A Brand Wordmark Lockup -->
    <div v-if="activeVariant === 'concept_a'" class="flex items-center" :class="props.class">
        <div
            class="flex aspect-square size-8 shrink-0 items-center justify-center rounded-lg bg-neutral-950 shadow-sm ring-1 ring-neutral-900/15 dark:ring-white/15"
        >
            <AppLogoIcon variant="concept_a" :framed="true" class="size-8 rounded-lg" />
        </div>
        <div class="ml-2.5 grid flex-1 text-left leading-tight">
            <div class="flex items-center gap-1.5">
                <span class="truncate text-sm font-bold tracking-tight text-foreground">Momentum</span>
                <span v-if="!compact" class="inline-block size-1.5 rounded-full bg-emerald-500" />
            </div>
            <span v-if="!compact" class="truncate text-[11px] font-medium text-muted-foreground">Strength &amp; Mobility</span>
        </div>
    </div>

    <!-- Classic Brand Lockup -->
    <div v-else class="flex items-center" :class="props.class">
        <div class="flex aspect-square size-8 shrink-0 items-center justify-center rounded-lg bg-emerald-600 text-white">
            <AppLogoIcon variant="classic" class="size-5" />
        </div>
        <div class="ml-2 grid flex-1 text-left text-sm leading-tight">
            <span class="truncate font-semibold tracking-tight">Momentum</span>
            <span v-if="!compact" class="truncate text-[11px] text-muted-foreground">Strength &amp; Mobility</span>
        </div>
    </div>
</template>
