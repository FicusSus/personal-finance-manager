export type TransactionType = 'income' | 'expense';

export type BudgetStatus = 'on_track' | 'warning' | 'exceeded';

export const CURRENCIES = ['USD', 'EUR', 'GBP', 'PLN', 'UAH', 'CZK', 'CHF', 'SEK', 'CAD', 'AUD'] as const;

export type Currency = (typeof CURRENCIES)[number];

export interface User {
    id: number;
    name: string;
    email: string;
    currency: Currency;
}

export interface Category {
    id: number;
    name: string;
    type: TransactionType;
    color: string;
    icon: string;
    /** Present only in responses of the category endpoints. */
    transactions_count?: number;
}

export interface Transaction {
    id: number;
    type: TransactionType;
    amount_cents: number;
    description: string | null;
    /** YYYY-MM-DD */
    occurred_on: string;
    category: Category | null;
}

export interface Totals {
    income_cents: number;
    expense_cents: number;
    net_cents: number;
}

export interface Usage {
    limit_cents: number;
    spent_cents: number;
    remaining_cents: number;
    percentage: number;
    status: BudgetStatus;
}

export interface BudgetLimit {
    category: Category;
    usage: Usage;
}

export interface Budget {
    id: number;
    /** YYYY-MM */
    month: string;
    alert_threshold: number;
    usage: Usage;
    limits: BudgetLimit[];
}

export interface SeriesPoint extends Totals {
    /** YYYY-MM-DD for daily points, YYYY-MM for monthly points */
    period: string;
}

export interface CategoryTotal {
    category: Category | null;
    amount_cents: number;
    transaction_count: number;
    percentage: number;
}

export interface Dashboard {
    month: string;
    all_time: Totals;
    totals: Totals;
    previous_totals: Totals;
    trend: SeriesPoint[];
    expense_distribution: CategoryTotal[];
    budget: Budget | null;
    recent_transactions: Transaction[];
}

export interface Report {
    date_from: string;
    date_to: string;
    totals: Totals;
    previous_totals: Totals;
    series: SeriesPoint[];
    expense_breakdown: CategoryTotal[];
    income_breakdown: CategoryTotal[];
}

export interface PageMeta {
    current_page: number;
    last_page: number;
    total: number;
}

export interface Paginated<T, Extra = unknown> {
    data: T[];
    meta: PageMeta & Extra;
}

export interface TransactionFilters {
    type?: TransactionType;
    category_id?: number;
    uncategorized?: boolean;
    date_from?: string;
    date_to?: string;
    search?: string;
}

export interface TransactionPayload {
    type: TransactionType;
    category_id: number | null;
    amount_cents: number | null;
    description: string | null;
    occurred_on: string;
}

export interface CategoryPayload {
    type?: TransactionType;
    name: string;
    color: string;
    icon: string;
}

export interface BudgetPayload {
    month?: string;
    limit_cents: number | null;
    alert_threshold: number;
    limits: { category_id: number; limit_cents: number }[];
}
