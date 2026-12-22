import { describe, expect, it } from 'vitest';
import { formatDate, formatMonth, isMonth, shiftMonth, today } from './dates';

describe('dates', () => {
    it('uses the local calendar day', () => {
        expect(today(new Date(2026, 0, 5, 23, 59))).toBe('2026-01-05');
        expect(formatDate('2026-03-01')).toBe('Mar 1, 2026');
        expect(formatMonth('2026-03')).toBe('March 2026');
    });

    it('moves between months across years', () => {
        expect(shiftMonth('2026-01', -1)).toBe('2025-12');
        expect(shiftMonth('2025-12', 1)).toBe('2026-01');
    });

    it('recognizes valid months', () => {
        expect(isMonth('2026-12')).toBe(true);
        expect(isMonth('2026-13')).toBe(false);
        expect(isMonth(undefined)).toBe(false);
    });
});
