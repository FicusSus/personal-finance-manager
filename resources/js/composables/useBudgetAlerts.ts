import { budgetsApi } from '@/api';
import { useToastStore } from '@/stores/toasts';
import type { Budget, BudgetStatus, Transaction } from '@/types';
import { formatMonth } from '@/utils/dates';

const MESSAGES: Record<Exclude<BudgetStatus, 'on_track'>, string> = {
    warning: 'is close to its limit',
    exceeded: 'is over its limit',
};

/** The most specific warning a new expense causes: its category first, then the whole month. */
export function budgetWarning(budget: Budget, transaction: Transaction): string | null {
    const limit = budget.limits.find(({ category }) => category.id === transaction.category?.id);
    const candidates = [
        { name: limit?.category.name, usage: limit?.usage },
        { name: 'Your monthly budget', usage: budget.usage },
    ];

    for (const { name, usage } of candidates) {
        if (name && usage && usage.status !== 'on_track') {
            return `${name} ${MESSAGES[usage.status]} for ${formatMonth(budget.month)} (${usage.percentage}% used).`;
        }
    }

    return null;
}

export function useBudgetAlerts() {
    const toasts = useToastStore();

    async function check(transaction: Transaction): Promise<void> {
        if (transaction.type !== 'expense') {
            return;
        }

        try {
            const { data } = await budgetsApi.list({ month: transaction.occurred_on.slice(0, 7) });
            const warning = data[0] ? budgetWarning(data[0], transaction) : null;

            if (warning) {
                toasts.show('warning', warning);
            }
        } catch {
            // The transaction is saved. The dashboard shows the budget status as well, so a
            // failed check is not worth an error message.
        }
    }

    return { check };
}
