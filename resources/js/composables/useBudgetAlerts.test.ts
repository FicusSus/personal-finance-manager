import type { Budget, BudgetStatus, Category, Transaction, Usage } from '@/types';
import { describe, expect, it } from 'vitest';
import { budgetWarning } from './useBudgetAlerts';

const food: Category = { id: 1, name: 'Food', type: 'expense', color: '#000000', icon: 'tag' };

const usage = (status: BudgetStatus, percentage: number): Usage => ({
    limit_cents: 10000,
    spent_cents: percentage * 100,
    remaining_cents: 10000 - percentage * 100,
    percentage,
    status,
});

const budget = (total: Usage, category: Usage): Budget => ({
    id: 1,
    month: '2026-03',
    alert_threshold: 80,
    usage: total,
    limits: [{ category: food, usage: category }],
});

const transaction = (category: Category | null): Transaction => ({
    id: 1,
    type: 'expense',
    amount_cents: 100,
    description: null,
    occurred_on: '2026-03-10',
    category,
});

describe('budgetWarning', () => {
    it('stays silent while spending is on track', () => {
        expect(
            budgetWarning(budget(usage('on_track', 10), usage('on_track', 10)), transaction(food)),
        ).toBeNull();
    });

    it('prefers the category over the whole month', () => {
        expect(budgetWarning(budget(usage('warning', 85), usage('exceeded', 120)), transaction(food))).toBe(
            'Food is over its limit for March 2026 (120% used).',
        );
    });

    it('does not mention a category the transaction does not belong to', () => {
        expect(budgetWarning(budget(usage('warning', 85), usage('exceeded', 120)), transaction(null))).toBe(
            'Your monthly budget is close to its limit for March 2026 (85% used).',
        );
    });
});
