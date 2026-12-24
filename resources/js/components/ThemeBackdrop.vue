<script setup lang="ts">
import { useAppearance } from '@/composables/useAppearance';

const { backgroundTheme } = useAppearance();
</script>

<template>
    <div
        v-if="backgroundTheme !== 'none'"
        aria-hidden="true"
        class="pointer-events-none absolute inset-0 overflow-hidden"
    >
        <div class="absolute inset-0 transition-opacity duration-300" :class="`momentum-theme-${backgroundTheme}`" />

        <!-- Subtle dune & sun silhouette accent for Terracotta Sun -->
        <svg
            v-if="backgroundTheme === 'terracotta_sun'"
            class="absolute inset-0 h-full w-full opacity-35"
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 600 320"
            preserveAspectRatio="xMidYMid slice"
        >
            <path d="M-20,275 Q180,205 340,255 T620,215 L620,340 L-20,340 Z" fill="rgba(234,88,12,0.14)" />
            <path d="M-20,300 Q220,245 410,285 T620,255 L620,340 L-20,340 Z" fill="rgba(217,119,6,0.14)" />
            <circle cx="510" cy="68" r="46" fill="none" stroke="rgba(234,88,12,0.28)" stroke-width="1.5" />
        </svg>
    </div>
</template>
