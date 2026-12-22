import { categoriesApi } from '@/api';
import type { Category, TransactionType } from '@/types';
import { defineStore } from 'pinia';
import { ref } from 'vue';

/**
 * Holds the categories, which most screens need, and a version number that grows with every
 * change to the user's data. useQuery watches the version and reloads what is on screen.
 */
export const useLedgerStore = defineStore('ledger', () => {
    const categories = ref<Category[]>([]);
    const categoriesLoaded = ref(false);
    const version = ref(0);

    async function loadCategories(): Promise<void> {
        categories.value = await categoriesApi.list();
        categoriesLoaded.value = true;
    }

    const categoriesOf = (type: TransactionType): Category[] =>
        categories.value.filter((category) => category.type === type);

    function markChanged(): void {
        version.value++;
    }

    /** Forgets the data of the previous user after logging out. */
    function clear(): void {
        categories.value = [];
        categoriesLoaded.value = false;
    }

    return { categories, categoriesLoaded, version, loadCategories, categoriesOf, markChanged, clear };
});
