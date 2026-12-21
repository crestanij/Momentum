<script setup lang="ts">
import { BarChart, HeatmapChart, LineChart } from 'echarts/charts';
import { CalendarComponent, GridComponent, LegendComponent, TooltipComponent, VisualMapComponent } from 'echarts/components';
import * as echarts from 'echarts/core';
import type { EChartsCoreOption } from 'echarts/core';
import { CanvasRenderer } from 'echarts/renderers';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

echarts.use([
    LineChart,
    BarChart,
    HeatmapChart,
    CalendarComponent,
    GridComponent,
    LegendComponent,
    TooltipComponent,
    VisualMapComponent,
    CanvasRenderer,
]);

const props = defineProps<{
    option: EChartsCoreOption;
    height?: string;
}>();

const emit = defineEmits<{
    (e: 'chartClick', params: unknown): void;
}>();

const container = ref<HTMLDivElement | null>(null);
let chart: echarts.ECharts | null = null;
let resizeObserver: ResizeObserver | null = null;
let themeObserver: MutationObserver | null = null;
let currentDark = false;

function initChart() {
    if (!container.value) return;
    currentDark = document.documentElement.classList.contains('dark');
    chart?.dispose();
    chart = echarts.init(container.value, currentDark ? 'dark' : undefined);
    chart.setOption({ backgroundColor: 'transparent', ...props.option }, true);
    chart.on('click', (params) => emit('chartClick', params));
}

onMounted(() => {
    if (!container.value) return;
    initChart();

    resizeObserver = new ResizeObserver(() => {
        chart?.resize();
    });
    resizeObserver.observe(container.value);

    themeObserver = new MutationObserver(() => {
        const nextDark = document.documentElement.classList.contains('dark');
        if (nextDark !== currentDark) {
            initChart();
        }
    });
    themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
});

watch(
    () => props.option,
    (next) => {
        chart?.setOption({ backgroundColor: 'transparent', ...next }, true);
    },
    { deep: true },
);

onBeforeUnmount(() => {
    themeObserver?.disconnect();
    resizeObserver?.disconnect();
    chart?.dispose();
    chart = null;
});
</script>

<template>
    <div ref="container" :style="{ height: height ?? '320px' }" class="w-full min-w-0 overflow-hidden" />
</template>
