<script setup lang="ts">
import { transactionsApi } from '@/api';
import { useQuery } from '@/composables/useQuery';
import type { Transaction } from '@/types';
import { ArrowLeftRight } from '@lucide/vue';
import { ref } from 'vue';
import { RouterLink } from 'vue-router';
import TransactionForm from './TransactionForm.vue';
import TransactionList from './TransactionList.vue';
import BaseCard from './ui/BaseCard.vue';
import BasePagination from './ui/BasePagination.vue';
import EmptyState from './ui/EmptyState.vue';
import QueryState from './ui/QueryState.vue';

/** The transactions behind a report, one page at a time. */
const { dateFrom, dateTo } = defineProps<{ dateFrom: string; dateTo: string }>();

const PER_PAGE = 10;

const page = ref(1);
const editing = ref<Transaction | null>(null);

const { data, error, loading, reload } = useQuery(
    (signal) =>
        transactionsApi.list(
            { date_from: dateFrom, date_to: dateTo, page: page.value, per_page: PER_PAGE },
            signal,
        ),
    [page],
);
</script>

<template>
    <BaseCard title="Transaction history">
        <template #action>
            <RouterLink
                :to="{ name: 'transactions', query: { from: dateFrom, to: dateTo } }"
                class="text-sm font-semibold text-brand hover:underline"
            >
                Filter
            </RouterLink>
        </template>
        <QueryState :ready="!!data" :error="error" :loading="loading" @retry="reload">
            <template v-if="data">
                <TransactionList
                    v-if="data.data.length"
                    :transactions="data.data"
                    @edit="(transaction) => (editing = transaction)"
                />
                <EmptyState v-else :icon="ArrowLeftRight" title="No transactions in this period" />
                <BasePagination
                    :meta="data.meta"
                    class="mt-3 border-t border-line pt-3"
                    @change="(number) => (page = number)"
                />
            </template>
        </QueryState>
        <TransactionForm v-if="editing" :transaction="editing" @close="editing = null" />
    </BaseCard>
</template>
