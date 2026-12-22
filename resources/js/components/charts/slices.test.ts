import type { CategoryTotal } from '@/types';
import { describe, expect, it } from 'vitest';
import { toSlices } from './slices';

const total = (id: number, amount: number): CategoryTotal => ({
    category: { id, name: `Category ${id}`, type: 'expense', color: '#123456', icon: 'tag' },
    amount_cents: amount,
    transaction_count: 1,
    percentage: amount / 10,
});

describe('toSlices', () => {
    it('folds small categories into one slice without losing money', () => {
        const breakdown = [300, 200, 200, 100, 100, 50, 50].map((amount, id) => total(id, amount));
        const slices = toSlices(breakdown);

        expect(slices).toHaveLength(6);
        expect(slices.at(-1)).toMatchObject({
            name: 'Other (2)',
            color: null,
            amountCents: 100,
            percentage: 10,
        });
        expect(slices.reduce((sum, slice) => sum + slice.amountCents, 0)).toBe(1000);
    });

    it('never folds a single category', () => {
        const breakdown = [300, 200, 200, 100, 100, 100].map((amount, id) => total(id, amount));

        expect(toSlices(breakdown).map((slice) => slice.name)).not.toContain('Other (1)');
    });

    it('names transactions without a category', () => {
        expect(toSlices([{ ...total(1, 1000), category: null }])[0]).toMatchObject({ name: 'Uncategorized' });
    });
});
