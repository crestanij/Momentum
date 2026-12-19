<script setup lang="ts">
import * as echarts from 'echarts';
import type { EChartsOption } from 'echarts';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps<{
    option: EChartsOption;
    height?: string;
}>();

const emit = defineEmits<{
    (e: 'chartClick', params: unknown): void;
}>();

const container = ref<HTMLDivElement | null>(null);
let chart: echarts.ECharts | null = null;
let resizeObserver: ResizeObserver | null = null;

onMounted(() => {
    if (!container.value) return;
    const isDark = document.documentElement.classList.contains('dark');
    chart = echarts.init(container.value, isDark ? 'dark' : undefined);
    chart.setOption({ backgroundColor: 'transparent', ...props.option });
    chart.on('click', (params) => emit('chartClick', params));

    resizeObserver = new ResizeObserver(() => {
        chart?.resize();
    });
    resizeObserver.observe(container.value);
});

watch(
    () => props.option,
    (next) => {
        chart?.setOption({ backgroundColor: 'transparent', ...next }, true);
    },
    { deep: true },
);

onBeforeUnmount(() => {
    resizeObserver?.disconnect();
    chart?.dispose();
    chart = null;
});
</script>

<template>
    <div ref="container" :style="{ height: height ?? '320px' }" class="w-full" />
</template>
