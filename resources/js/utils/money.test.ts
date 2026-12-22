import { describe, expect, it } from 'vitest';
import { centsToInput, formatMoney, parseMoney } from './money';

describe('parseMoney', () => {
    it.each([
        ['12', 1200],
        ['12.5', 1250],
        ['12,50', 1250],
        ['0.07', 7],
        ['1,234.56', 123456],
        ['1 234,56', 123456],
        ['1.234', 123400],
        [' 19.99 ', 1999],
        ['1,234,567', 123456700],
    ])('reads %s as %i cents', (input, cents) => {
        expect(parseMoney(input)).toBe(cents);
    });

    it.each(['', '0', '0.00', '-5', 'abc', '1.2.3', '12.345.6', '1e5', '12.'])('rejects "%s"', (input) => {
        expect(parseMoney(input)).toBeNull();
    });
});

describe('formatting', () => {
    it('formats cents as currency', () => {
        expect(formatMoney(123456, 'USD')).toBe('$1,234.56');
        expect(formatMoney(-5, 'EUR')).toBe('-€0.05');
    });

    it('fills inputs with a value that parses back to the same amount', () => {
        for (const cents of [1, 10, 1999, 99_999_999_999]) {
            expect(parseMoney(centsToInput(cents))).toBe(cents);
        }
    });
});
