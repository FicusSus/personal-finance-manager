import { transactionsApi } from '@/api';
import type { TransactionFilters } from '@/types';
import { useSubmit } from './useSubmit';

export function useCsvExport() {
    const { processing: exporting, submit } = useSubmit();

    async function exportCsv(filters: TransactionFilters, filename: string): Promise<void> {
        await submit(async () => {
            const url = URL.createObjectURL(await transactionsApi.exportCsv(filters));
            const link = document.createElement('a');
            link.href = url;
            link.download = filename;
            link.click();
            URL.revokeObjectURL(url);
        });
    }

    return { exporting, exportCsv };
}
