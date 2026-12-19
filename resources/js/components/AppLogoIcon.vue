<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

interface Props {
    className?: HTMLAttributes['class'];
}

defineProps<Props>();
</script>

<template>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 36 36" fill="none" :class="className" v-bind="$attrs">
        <circle cx="18" cy="18" r="15" stroke="currentColor" stroke-opacity="0.28" stroke-width="2.75" />
        <path d="M18 3a15 15 0 0 1 13 7.5" stroke="currentColor" stroke-width="2.75" stroke-linecap="round" />
        <path
            d="M11 24V12l7 7 7-7v12"
            stroke="currentColor"
            stroke-width="2.75"
            stroke-linecap="round"
            stroke-linejoin="round"
        />
    </svg>
</template>
