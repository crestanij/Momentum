<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';

interface Props {
    class?: string;
}

defineProps<Props>();
</script>

<template>
    <div class="flex aspect-square size-8 items-center justify-center rounded-lg bg-emerald-600 text-white">
        <AppLogoIcon class="size-5" />
    </div>
    <div class="ml-2 grid flex-1 text-left text-sm leading-tight">
        <span class="truncate font-semibold tracking-tight">Momentum</span>
        <span class="truncate text-[11px] text-muted-foreground">Strength &amp; Mobility</span>
    </div>
</template>
