<script setup lang="ts">
import { useMoney } from '@/composables/useMoney';
import type { CategoryTotal } from '@/types';
import type { ChartData, ChartOptions } from 'chart.js';
import { computed } from 'vue';
import BaseChart from './BaseChart.vue';
import { tooltipStyle, type ChartPalette } from './palette';
import { toSlices } from './slices';

const { breakdown } = defineProps<{ breakdown: CategoryTotal[]; totalCents: number; description: string }>();

const { money } = useMoney();
const slices = computed(() => toSlices(breakdown));

const data = (palette: ChartPalette): ChartData<'doughnut'> => ({
    labels: slices.value.map((slice) => slice.name),
    datasets: [
        {
            data: slices.value.map((slice) => slice.amountCents),
            backgroundColor: slices.value.map((slice) => slice.color ?? palette.other),
            borderColor: palette.surface,
            borderWidth: 2,
        },
    ],
});

const options = (palette: ChartPalette): ChartOptions<'doughnut'> => ({
    responsive: true,
    maintainAspectRatio: false,
    animation: { duration: 250 },
    cutout: '72%',
    plugins: {
        tooltip: {
            ...tooltipStyle(palette),
            callbacks: {
                label: (item) => ` ${money(item.parsed)} (${slices.value[item.dataIndex]?.percentage}%)`,
            },
        },
    },
});
</script>

<template>
    <div class="flex flex-col items-center gap-5 sm:flex-row lg:flex-col">
        <div class="relative size-44 shrink-0">
            <div class="absolute inset-0 flex flex-col items-center justify-center">
                <span class="text-xs text-muted">Total</span>
                <span class="text-sm font-semibold">{{ money(totalCents) }}</span>
            </div>
            <BaseChart type="doughnut" :data="data" :options="options" :description="description" />
        </div>
        <ul class="w-full min-w-0 space-y-2.5 text-sm">
            <li v-for="slice in slices" :key="slice.key" class="flex items-center gap-2.5">
                <span
                    class="size-2.5 shrink-0 rounded-sm bg-other"
                    :style="slice.color ? { backgroundColor: slice.color } : undefined"
                    aria-hidden="true"
                />
                <span class="min-w-0 flex-1 truncate">{{ slice.name }}</span>
                <span class="tabular-nums">{{ money(slice.amountCents) }}</span>
                <span class="w-12 text-right text-muted tabular-nums">{{ slice.percentage }}%</span>
            </li>
        </ul>
    </div>
</template>
