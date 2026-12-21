<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';

interface Props {
    class?: string;
    compact?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    compact: false,
});
</script>

<template>
    <div class="flex items-center" :class="props.class">
        <div
            class="flex aspect-square size-8 shrink-0 items-center justify-center rounded-lg bg-neutral-950 shadow-sm ring-1 ring-neutral-900/15 dark:ring-white/15"
        >
            <AppLogoIcon :framed="true" class="size-8 rounded-lg" />
        </div>
        <div class="ml-2.5 grid flex-1 text-left leading-tight">
            <div class="flex items-center gap-1.5">
                <span class="truncate text-sm font-bold tracking-tight text-foreground">Momentum</span>
                <span v-if="!compact" class="inline-block size-1.5 rounded-full bg-emerald-500" />
            </div>
            <span v-if="!compact" class="truncate text-[11px] font-medium text-muted-foreground">Strength &amp; Mobility</span>
        </div>
    </div>
</template>
