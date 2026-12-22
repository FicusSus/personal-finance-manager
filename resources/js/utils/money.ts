import type { Currency } from '@/types';

export const LOCALE = 'en-US';

/** Formats an integer number of cents, for example 123456 as $1,234.56. */
export function formatMoney(cents: number, currency: Currency): string {
    return new Intl.NumberFormat(LOCALE, { style: 'currency', currency }).format(cents / 100);
}

/** Short form for chart axes, for example $1.2K. */
export function formatMoneyCompact(cents: number, currency: Currency): string {
    return new Intl.NumberFormat(LOCALE, {
        style: 'currency',
        currency,
        notation: 'compact',
        maximumFractionDigits: 1,
    }).format(cents / 100);
}

const AMOUNT =
    /^(?<whole>\d+|\d{1,3}(?<group>[ ,.])\d{3}(?:\k<group>\d{3})*)(?:(?<point>[.,])(?<fraction>\d{1,2}))?$/;

/**
 * Converts typed text to cents without floating point arithmetic. The last separator
 * followed by one or two digits is the decimal one, so "1,234.5" and "1 234,50" both work.
 * Returns null when the text is not a positive amount.
 */
export function parseMoney(input: string): number | null {
    const { whole, group, point, fraction = '' } = AMOUNT.exec(input.trim())?.groups ?? {};

    if (!whole || (group && group === point)) {
        return null;
    }

    const cents = Number(whole.replace(/\D/g, '')) * 100 + Number(fraction.padEnd(2, '0'));

    return Number.isSafeInteger(cents) && cents > 0 ? cents : null;
}

/** Inverse of parseMoney, used to fill inputs when editing. */
export function centsToInput(cents: number): string {
    return `${Math.trunc(cents / 100)}.${String(cents % 100).padStart(2, '0')}`;
}

/** Tells a usable amount from an empty (null) or invalid (NaN) field. */
export const isAmount = (cents: number | null | undefined): cents is number => Number.isSafeInteger(cents);
