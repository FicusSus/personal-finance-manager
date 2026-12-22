<script setup lang="ts">
import { useMoney } from '@/composables/useMoney';
import type { SeriesPoint } from '@/types';
import { formatDate, formatMonth, formatMonthShort } from '@/utils/dates';
import type { ChartData, ChartOptions } from 'chart.js';
import BaseChart from './BaseChart.vue';
import { tooltipStyle, type ChartPalette } from './palette';

const { series } = defineProps<{ series: SeriesPoint[]; description: string }>();

const { money, moneyCompact } = useMoney();

/** Gives the axis distinct labels while there is nothing to show yet. */
const EMPTY_AXIS_MAX_CENTS = 10_000;

const DAILY_PERIOD_LENGTH = 'YYYY-MM-DD'.length;

const isDaily = (period: string): boolean => period.length === DAILY_PERIOD_LENGTH;
const axisLabel = (period: string): string =>
    isDaily(period) ? String(Number(period.slice(-2))) : formatMonthShort(period);
const fullLabel = (period: string): string => (isDaily(period) ? formatDate(period) : formatMonth(period));

function data(palette: ChartPalette): ChartData<'bar'> {
    const bars = { borderRadius: 4, maxBarThickness: 24, borderSkipped: 'start' as const };

    return {
        labels: series.map(({ period }) => axisLabel(period)),
        datasets: [
            {
                ...bars,
                label: 'Income',
                data: series.map((point) => point.income_cents),
                backgroundColor: palette.income,
            },
            {
                ...bars,
                label: 'Expenses',
                data: series.map((point) => point.expense_cents),
                backgroundColor: palette.expense,
            },
        ],
    };
}

function options(palette: ChartPalette): ChartOptions<'bar'> {
    const ticks = { color: palette.muted, font: { family: palette.font, size: 12 } };

    return {
        responsive: true,
        maintainAspectRatio: false,
        animation: { duration: 250 },
        interaction: { mode: 'index', intersect: false },
        scales: {
            x: {
                grid: { display: false },
                border: { color: palette.line },
                ticks: { ...ticks, maxRotation: 0 },
            },
            y: {
                beginAtZero: true,
                suggestedMax: EMPTY_AXIS_MAX_CENTS,
                grid: { color: palette.line },
                border: { display: false },
                ticks: { ...ticks, maxTicksLimit: 5, callback: (value) => moneyCompact(Number(value)) },
            },
        },
        plugins: {
            tooltip: {
                ...tooltipStyle(palette),
                callbacks: {
                    title: ([item]) => (item ? fullLabel(series[item.dataIndex]!.period) : ''),
                    label: (item) => ` ${item.dataset.label}: ${money(item.parsed.y ?? 0)}`,
                },
            },
        },
    };
}
</script>

<template>
    <div>
        <ul class="mb-3 flex gap-4 text-sm text-muted" aria-hidden="true">
            <li class="flex items-center gap-2"><span class="size-2.5 rounded-sm bg-income" />Income</li>
            <li class="flex items-center gap-2"><span class="size-2.5 rounded-sm bg-expense" />Expenses</li>
        </ul>
        <div class="h-60 lg:h-80">
            <BaseChart type="bar" :data="data" :options="options" :description="description" />
        </div>
    </div>
</template>
