<script setup lang="ts" generic="TType extends 'bar' | 'doughnut'">
import { useTheme } from '@/composables/useTheme';
import {
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    DoughnutController,
    LinearScale,
    Tooltip,
    type ChartData,
    type ChartOptions,
} from 'chart.js';
import { computed, onBeforeUnmount, onMounted, useTemplateRef, watch } from 'vue';
import type { ChartPalette } from './palette';
import { readPalette } from './palette';

Chart.register(
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    DoughnutController,
    LinearScale,
    Tooltip,
);

const props = defineProps<{
    type: TType;
    description: string;
    data: (palette: ChartPalette) => ChartData<TType>;
    options: (palette: ChartPalette) => ChartOptions<TType>;
}>();

const { isDark } = useTheme();
const canvas = useTemplateRef('canvas');
let chart: Chart<TType> | undefined;

/** Calling both functions here makes everything they read a dependency, so new data redraws the chart. */
const config = computed(() => {
    void isDark.value; // The colors in the palette depend on the theme.
    const palette = readPalette();

    return { type: props.type, data: props.data(palette), options: props.options(palette) };
});

function draw(): void {
    chart?.destroy();
    chart = canvas.value ? new Chart<TType>(canvas.value, config.value) : undefined;
}

onMounted(draw);
onBeforeUnmount(() => chart?.destroy());
watch(config, draw, { flush: 'post' });
</script>

<template>
    <div class="relative size-full">
        <canvas ref="canvas" role="img" :aria-label="description" />
    </div>
</template>
