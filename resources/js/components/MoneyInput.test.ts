import { mount } from '@vue/test-utils';
import { createPinia } from 'pinia';
import { describe, expect, it } from 'vitest';
import MoneyInput from './MoneyInput.vue';

const mountWith = (modelValue: number | null) =>
    mount(MoneyInput, { props: { modelValue }, global: { plugins: [createPinia()] } });

describe('MoneyInput', () => {
    it('shows cents as a decimal amount', () => {
        expect(mountWith(1999).find('input').element.value).toBe('19.99');
    });

    it('emits cents and distinguishes empty from invalid text', async () => {
        const wrapper = mountWith(null);
        const input = wrapper.find('input');

        await input.setValue('12,5');
        await input.setValue('12,5x');
        expect(input.attributes('aria-invalid')).toBe('true');
        await input.setValue(' ');

        expect(wrapper.emitted('update:modelValue')).toEqual([[1250], [NaN], [null]]);
    });
});
