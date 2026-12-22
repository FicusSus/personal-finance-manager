import { useLedgerStore } from '@/stores/ledger';
import type { TransactionFilters } from '@/types';
import { computed, onScopeDispose, reactive, watch } from 'vue';
import { useRoute, useRouter, type LocationQuery } from 'vue-router';

/** Filter values as strings, the way form controls and the address bar hold them. */
export interface FilterForm {
    search: string;
    type: string;
    /** A category id, "none" for transactions without a category, or empty for all. */
    category: string;
    from: string;
    to: string;
}

const EMPTY: FilterForm = { search: '', type: '', category: '', from: '', to: '' };

const TYPING_DELAY_MS = 300;

const isDate = (value: string): boolean => /^\d{4}-\d{2}-\d{2}$/.test(value);

export function readFilters(query: LocationQuery): FilterForm {
    const read = (key: keyof FilterForm): string => (typeof query[key] === 'string' ? query[key] : '');
    const type = read('type');

    return {
        search: read('search'),
        type: type === 'income' || type === 'expense' ? type : '',
        category: /^(none|\d+)$/.test(read('category')) ? read('category') : '',
        from: isDate(read('from')) ? read('from') : '',
        to: isDate(read('to')) ? read('to') : '',
    };
}

export function toApiFilters({ search, type, category, from, to }: FilterForm): TransactionFilters {
    return {
        search: search || undefined,
        type: type === 'income' || type === 'expense' ? type : undefined,
        category_id: category && category !== 'none' ? Number(category) : undefined,
        uncategorized: category === 'none' || undefined,
        date_from: from || undefined,
        date_to: to || undefined,
    };
}

/** Keeps the filters in the address bar, so a filtered list survives a reload and can be bookmarked. */
export function useTransactionFilters() {
    const route = useRoute();
    const router = useRouter();
    const ledger = useLedgerStore();
    const form = reactive<FilterForm>(readFilters(route.query));

    const applied = computed(() => readFilters(route.query));
    // Compared as text, so that turning a page does not count as a change of the filters.
    const appliedKey = computed(() => JSON.stringify(applied.value));
    const filters = computed(() => toApiFilters(JSON.parse(appliedKey.value) as FilterForm));
    const isFiltered = computed(() => Object.values(applied.value).some(Boolean));
    const page = computed(() => Math.max(1, Number.parseInt(String(route.query.page), 10) || 1));

    let timer: ReturnType<typeof setTimeout> | undefined;

    function apply(): void {
        clearTimeout(timer);
        const query = Object.fromEntries(Object.entries(form).filter(([, value]) => value));

        if (JSON.stringify(readFilters(query)) !== appliedKey.value) {
            void router.replace({ query });
        }
    }

    watch(() => [form.category, form.from, form.to], apply);
    watch(
        () => form.search,
        () => {
            clearTimeout(timer);
            timer = setTimeout(apply, TYPING_DELAY_MS);
        },
    );
    watch(
        () => form.type,
        (type) => {
            const category = ledger.categories.find(({ id }) => String(id) === form.category);

            // A category of the other type would always give an empty list.
            if (type && category && category.type !== type) {
                form.category = '';
            }

            apply();
        },
    );
    // Follows the browser's back and forward buttons.
    watch(appliedKey, () => Object.assign(form, applied.value));
    onScopeDispose(() => clearTimeout(timer));

    function reset(): void {
        Object.assign(form, EMPTY);
    }

    function goToPage(number: number): void {
        void router.push({ query: { ...route.query, page: number > 1 ? number : undefined } });
    }

    return { form, filters, page, isFiltered, reset, goToPage };
}
