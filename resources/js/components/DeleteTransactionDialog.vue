<script setup lang="ts">
import { transactionsApi } from '@/api';
import { useMoney } from '@/composables/useMoney';
import { useSubmit } from '@/composables/useSubmit';
import { useLedgerStore } from '@/stores/ledger';
import { useToastStore } from '@/stores/toasts';
import type { Transaction } from '@/types';
import { formatDate } from '@/utils/dates';
import ConfirmDialog from './ui/ConfirmDialog.vue';

const { transaction } = defineProps<{ transaction: Transaction }>();

const emit = defineEmits<{ close: [] }>();

const ledger = useLedgerStore();
const toasts = useToastStore();
const { money } = useMoney();
const { processing, submit } = useSubmit();

async function remove(): Promise<void> {
    if (await submit(() => transactionsApi.remove(transaction.id))) {
        toasts.show('success', 'Transaction deleted.');
        ledger.markChanged();
        emit('close');
    }
}
</script>

<template>
    <ConfirmDialog
        title="Delete transaction?"
        confirm-label="Delete"
        :processing="processing"
        @confirm="remove"
        @close="emit('close')"
    >
        The {{ transaction.type }} of {{ money(transaction.amount_cents) }} from
        {{ formatDate(transaction.occurred_on) }} will be removed from your balance and reports.
    </ConfirmDialog>
</template>
