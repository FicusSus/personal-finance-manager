import { useTheme } from '@/composables/useTheme';
import type { SeriesPoint } from '@/types';
import { enableAutoUnmount, mount } from '@vue/test-utils';
import { createPinia } from 'pinia';
import { nextTick } from 'vue';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import IncomeExpenseChart from './IncomeExpenseChart.vue';

interface DrawnConfig {
    data: { labels: string[]; datasets: { data: number[] }[] };
}

const drawn = vi.hoisted((): DrawnConfig[] => []);

// jsdom has no canvas, so the test records what would be drawn.
vi.mock('chart.js', async (importOriginal) => ({
    ...(await importOriginal<typeof import('chart.js')>()),
    Chart: class {
        static register(): void {}

        constructor(_canvas: HTMLCanvasElement, config: DrawnConfig) {
            drawn.push(config);
        }

        destroy(): void {}
    },
}));

const point = (period: string, income: number, expense: number): SeriesPoint => ({
    period,
    income_cents: income,
    expense_cents: expense,
    net_cents: income - expense,
});

enableAutoUnmount(afterEach);

describe('IncomeExpenseChart', () => {
    beforeEach(() => {
        drawn.length = 0;
    });

    it('redraws when the series changes', async () => {
        const wrapper = mount(IncomeExpenseChart, {
            props: { series: [point('2026-03-05', 100, 50)], description: 'Report' },
            global: { plugins: [createPinia()] },
        });

        await wrapper.setProps({ series: [point('2026-03', 300, 200), point('2026-04', 0, 10)] });

        expect(drawn[0]?.data.labels).toEqual(['5']);
        expect(drawn.at(-1)?.data.labels).toEqual(['Mar', 'Apr']);
        expect(drawn.at(-1)?.data.datasets.map(({ data }) => data)).toEqual([
            [300, 0],
            [200, 10],
        ]);
    });

    it('redraws in the colors of the new theme', async () => {
        mount(IncomeExpenseChart, {
            props: { series: [point('2026-03', 1, 1)], description: 'Report' },
            global: { plugins: [createPinia()] },
        });

        useTheme().toggle();
        await nextTick();

        expect(drawn).toHaveLength(2);
    });
});
