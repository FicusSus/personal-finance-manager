import type { CategoryTotal } from '@/types';

export interface Slice {
    key: string;
    name: string;
    icon?: string;
    /** Null means the neutral color of the theme. */
    color: string | null;
    amountCents: number;
    percentage: number;
}

const MAX_NAMED_SLICES = 5;

/** Keeps the largest categories and folds the rest into "Other", so the chart stays readable. */
export function toSlices(breakdown: CategoryTotal[], maxNamed = MAX_NAMED_SLICES): Slice[] {
    const named = breakdown.length <= maxNamed + 1 ? breakdown : breakdown.slice(0, maxNamed);
    const rest = breakdown.slice(named.length);

    const slices = named.map(({ category, amount_cents, percentage }): Slice => ({
        key: String(category?.id ?? 'uncategorized'),
        name: category?.name ?? 'Uncategorized',
        icon: category?.icon,
        color: category?.color ?? null,
        amountCents: amount_cents,
        percentage,
    }));

    if (rest.length > 0) {
        slices.push({
            key: 'other',
            name: `Other (${rest.length})`,
            color: null,
            amountCents: rest.reduce((sum, item) => sum + item.amount_cents, 0),
            percentage: Math.round(rest.reduce((sum, item) => sum + item.percentage, 0) * 10) / 10,
        });
    }

    return slices;
}
