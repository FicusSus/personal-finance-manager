import { useLedgerStore } from '@/stores/ledger';
import { onScopeDispose, ref, shallowRef, watch, type Ref, type WatchSource } from 'vue';

interface Query<T> {
    /** The last successful result. It stays visible while a newer one is loading. */
    data: Readonly<Ref<T | undefined>>;
    error: Readonly<Ref<string | null>>;
    loading: Readonly<Ref<boolean>>;
    reload: () => Promise<void>;
}

/**
 * Loads data now, whenever one of the sources changes, and after every change to the ledger.
 * A newer request cancels the previous one, so responses can never arrive out of order.
 */
export function useQuery<T>(
    load: (signal: AbortSignal) => Promise<T>,
    sources: WatchSource[] = [],
): Query<T> {
    const ledger = useLedgerStore();
    const data = shallowRef<T>();
    const error = ref<string | null>(null);
    const loading = ref(false);
    let controller: AbortController | undefined;

    async function reload(): Promise<void> {
        controller?.abort();
        const current = (controller = new AbortController());
        loading.value = true;

        try {
            const result = await load(current.signal);

            if (!current.signal.aborted) {
                data.value = result;
                error.value = null;
            }
        } catch (reason) {
            if (!current.signal.aborted) {
                error.value = reason instanceof Error ? reason.message : 'Unable to load the data.';
            }
        } finally {
            if (controller === current) {
                loading.value = false;
            }
        }
    }

    watch([() => ledger.version, ...sources], reload, { immediate: true });
    onScopeDispose(() => controller?.abort());

    return { data, error, loading, reload };
}
