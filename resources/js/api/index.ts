import { http } from '@/api/client';
import type {
    Budget,
    BudgetPayload,
    Category,
    CategoryPayload,
    Currency,
    Dashboard,
    Paginated,
    Report,
    Totals,
    Transaction,
    TransactionFilters,
    TransactionPayload,
    User,
} from '@/types';

interface Resource<T> {
    data: T;
}

export interface Credentials {
    email: string;
    password: string;
    remember: boolean;
}

export interface Registration {
    name: string;
    email: string;
    password: string;
    password_confirmation: string;
    currency: Currency;
}

export type Profile = Pick<User, 'name' | 'email' | 'currency'>;

export interface PasswordChange {
    current_password: string;
    password: string;
    password_confirmation: string;
}

const unwrap = async <T>(response: Promise<Resource<T>>): Promise<T> => (await response).data;

export const authApi = {
    login: (credentials: Credentials) => unwrap(http.post<Resource<User>>('/login', credentials)),
    register: (registration: Registration) => unwrap(http.post<Resource<User>>('/register', registration)),
    logout: () => http.send('POST', '/logout'),
    user: () => unwrap(http.get<Resource<User>>('/user')),
    updateProfile: (profile: Profile) => unwrap(http.put<Resource<User>>('/user', profile)),
    updatePassword: (change: PasswordChange) => http.send('PUT', '/user/password', change),
};

export const categoriesApi = {
    list: () => unwrap(http.get<Resource<Category[]>>('/categories')),
    create: (payload: CategoryPayload) => unwrap(http.post<Resource<Category>>('/categories', payload)),
    update: (id: number, payload: CategoryPayload) =>
        unwrap(http.put<Resource<Category>>(`/categories/${id}`, payload)),
    remove: (id: number) => http.send('DELETE', `/categories/${id}`),
};

export const transactionsApi = {
    list: (filters: TransactionFilters & { page?: number; per_page?: number }, signal?: AbortSignal) =>
        http.get<Paginated<Transaction, { totals: Totals }>>('/transactions', { ...filters }, signal),
    create: (payload: TransactionPayload) =>
        unwrap(http.post<Resource<Transaction>>('/transactions', payload)),
    update: (id: number, payload: TransactionPayload) =>
        unwrap(http.put<Resource<Transaction>>(`/transactions/${id}`, payload)),
    remove: (id: number) => http.send('DELETE', `/transactions/${id}`),
    exportCsv: (filters: TransactionFilters) => http.blob('/transactions/export', { ...filters }),
};

export const budgetsApi = {
    list: (query: { page?: number; month?: string }, signal?: AbortSignal) =>
        http.get<Paginated<Budget>>('/budgets', query, signal),
    create: (payload: BudgetPayload) => unwrap(http.post<Resource<Budget>>('/budgets', payload)),
    update: (id: number, payload: BudgetPayload) =>
        unwrap(http.put<Resource<Budget>>(`/budgets/${id}`, payload)),
    remove: (id: number) => http.send('DELETE', `/budgets/${id}`),
};

export const reportsApi = {
    dashboard: (month: string, signal?: AbortSignal) =>
        unwrap(http.get<Resource<Dashboard>>('/dashboard', { month }, signal)),
    monthly: (month: string, signal?: AbortSignal) =>
        unwrap(http.get<Resource<Report>>('/reports/monthly', { month }, signal)),
    yearly: (year: number, signal?: AbortSignal) =>
        unwrap(http.get<Resource<Report>>('/reports/yearly', { year }, signal)),
};
