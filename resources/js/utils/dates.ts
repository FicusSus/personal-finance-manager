import { LOCALE } from './money';

/*
 * Dates travel as plain "YYYY-MM-DD" and "YYYY-MM" strings. They are turned into Date
 * objects only in local time: new Date('2026-03-01') would mean UTC midnight and show
 * the previous day west of Greenwich.
 */

const pad = (value: number): string => String(value).padStart(2, '0');

function toDate(value: string): Date {
    const [year = 1970, month = 1, day = 1] = value.split('-').map(Number);

    return new Date(year, month - 1, day);
}

const format = (value: string, options: Intl.DateTimeFormatOptions): string =>
    new Intl.DateTimeFormat(LOCALE, options).format(toDate(value));

export const today = (now = new Date()): string =>
    `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;

export const currentMonth = (): string => today().slice(0, 7);

export function shiftMonth(month: string, offset: number): string {
    const date = toDate(month);
    date.setMonth(date.getMonth() + offset);

    return today(date).slice(0, 7);
}

/** March 2026 */
export const formatMonth = (month: string): string => format(month, { month: 'long', year: 'numeric' });

/** Mar */
export const formatMonthShort = (month: string): string => format(month, { month: 'short' });

/** Mar 5, 2026 */
export const formatDate = (date: string): string =>
    format(date, { month: 'short', day: 'numeric', year: 'numeric' });

export const isMonth = (value: unknown): value is string =>
    typeof value === 'string' && /^\d{4}-(0[1-9]|1[0-2])$/.test(value);
