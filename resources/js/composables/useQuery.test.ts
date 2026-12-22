import { useLedgerStore } from '@/stores/ledger';
import { flushPromises } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { effectScope, ref } from 'vue';
import { useQuery } from './useQuery';

describe('useQuery', () => {
    beforeEach(() => setActivePinia(createPinia()));

    it('ignores a slow response that was replaced by a newer request', async () => {
        const month = ref('old');
        const resolvers: Record<string, (value: string) => void> = {};
        const load = () => {
            const requested = month.value;

            return new Promise<string>((resolve) => (resolvers[requested] = resolve));
        };
        const query = effectScope().run(() => useQuery(load, [month]))!;

        month.value = 'new';
        await flushPromises();
        resolvers.new!('new data');
        await flushPromises();
        resolvers.old!('old data');
        await flushPromises();

        expect(query.data.value).toBe('new data');
        expect(query.loading.value).toBe(false);
    });

    it('reloads after a ledger change and keeps old data when that fails', async () => {
        const load = vi.fn().mockResolvedValueOnce('first').mockRejectedValueOnce(new Error('Offline'));
        const query = effectScope().run(() => useQuery<string>(load))!;
        await flushPromises();

        useLedgerStore().markChanged();
        await flushPromises();

        expect(load).toHaveBeenCalledTimes(2);
        expect(query.data.value).toBe('first');
        expect(query.error.value).toBe('Offline');
    });
});
