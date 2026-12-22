import type { Usage } from '@/types';
import { mount } from '@vue/test-utils';
import { createPinia } from 'pinia';
import { describe, expect, it } from 'vitest';
import UsageBar from './UsageBar.vue';

const mountWith = (usage: Usage) =>
    mount(UsageBar, { props: { label: 'Food', usage }, global: { plugins: [createPinia()] } });

describe('UsageBar', () => {
    it('states an exceeded limit in words and caps the bar at full width', () => {
        const wrapper = mountWith({
            limit_cents: 10000,
            spent_cents: 12500,
            remaining_cents: -2500,
            percentage: 125,
            status: 'exceeded',
        });

        expect(wrapper.text()).toContain('Over the limit · 125%');
        expect(wrapper.text()).toContain('$25.00 over');
        expect(wrapper.find('[role=progressbar]').attributes('aria-valuenow')).toBe('100');
        expect(wrapper.find('[role=progressbar] > div').attributes('style')).toContain('width: 100%');
    });

    it('shows what is left while on track', () => {
        const wrapper = mountWith({
            limit_cents: 10000,
            spent_cents: 2500,
            remaining_cents: 7500,
            percentage: 25,
            status: 'on_track',
        });

        expect(wrapper.text()).toContain('$75.00 left');
    });
});
