<script setup lang="ts">
import { useAppearance } from '@/composables/useAppearance';

const { backgroundTheme } = useAppearance();
</script>

<template>
    <div v-if="backgroundTheme === 'emerald_aura'" aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
        <div
            class="absolute inset-0 bg-[radial-gradient(circle_at_50%_38%,rgba(16,185,129,0.11),transparent_58%)] dark:bg-[radial-gradient(circle_at_50%_38%,rgba(16,185,129,0.16),transparent_58%)]"
        />
        <div
            class="absolute inset-x-0 top-0 h-80 bg-[radial-gradient(ellipse_70%_75%_at_82%_-10%,rgba(16,185,129,0.10),transparent_70%)] dark:bg-[radial-gradient(ellipse_70%_75%_at_82%_-10%,rgba(16,185,129,0.14),transparent_70%)]"
        />
    </div>

    <div v-else-if="backgroundTheme === 'midnight_aurora'" aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
        <div
            class="absolute -top-28 -left-24 h-96 w-96 rounded-full bg-emerald-500/14 blur-3xl dark:bg-emerald-500/20"
        />
        <div
            class="absolute top-1/4 -right-24 h-[28rem] w-[28rem] rounded-full bg-indigo-500/14 blur-3xl dark:bg-indigo-500/20"
        />
        <div
            class="absolute bottom-0 left-1/3 h-80 w-80 rounded-full bg-cyan-500/10 blur-3xl dark:bg-cyan-400/15"
        />
    </div>
</template>
