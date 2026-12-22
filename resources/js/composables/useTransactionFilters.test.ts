import { describe, expect, it } from 'vitest';
import { readFilters, toApiFilters } from './useTransactionFilters';

describe('transaction filters', () => {
    it('drops invalid values from the address bar', () => {
        expect(
            readFilters({ type: 'transfer', category: 'abc', from: 'yesterday', to: '2026-01-31' }),
        ).toEqual({
            search: '',
            type: '',
            category: '',
            from: '',
            to: '2026-01-31',
        });
    });

    it('translates form values into API parameters', () => {
        const form = { search: '', type: 'expense', category: '7', from: '2026-01-01', to: '' };

        expect(toApiFilters(form)).toEqual({ type: 'expense', category_id: 7, date_from: '2026-01-01' });
        expect(toApiFilters({ ...form, category: 'none' })).toMatchObject({ uncategorized: true });
    });
});
