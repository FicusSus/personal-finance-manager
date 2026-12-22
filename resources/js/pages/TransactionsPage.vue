<script setup lang="ts">
import { transactionsApi } from '@/api';
import DeleteTransactionDialog from '@/components/DeleteTransactionDialog.vue';
import TransactionForm from '@/components/TransactionForm.vue';
import TransactionList from '@/components/TransactionList.vue';
import BaseButton from '@/components/ui/BaseButton.vue';
import BaseCard from '@/components/ui/BaseCard.vue';
import BasePagination from '@/components/ui/BasePagination.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import FormField from '@/components/ui/FormField.vue';
import PageHeader from '@/components/ui/PageHeader.vue';
import QueryState from '@/components/ui/QueryState.vue';
import { useCsvExport } from '@/composables/useCsvExport';
import { useMoney } from '@/composables/useMoney';
import { useQuery } from '@/composables/useQuery';
import { useTransactionFilters } from '@/composables/useTransactionFilters';
import { useLedgerStore } from '@/stores/ledger';
import type { Transaction } from '@/types';
import { today } from '@/utils/dates';
import { Download, SearchX } from '@lucide/vue';
import { computed, ref } from 'vue';

const ledger = useLedgerStore();
const { money } = useMoney();
const { exporting, exportCsv } = useCsvExport();
const { form, filters, page, isFiltered, reset, goToPage } = useTransactionFilters();

const editing = ref<Transaction | null>(null);
const deleting = ref<Transaction | null>(null);

const { data, error, loading, reload } = useQuery(
    async (signal) => {
        const result = await transactionsApi.list({ ...filters.value, page: page.value }, signal);

        // Deleting the last item of the last page leaves the page number out of range.
        if (result.meta.current_page > result.meta.last_page) {
            goToPage(result.meta.last_page);
        }

        return result;
    },
    [filters, page],
);

const categoryGroups = computed(() =>
    [
        { label: 'Expenses', categories: ledger.categoriesOf('expense'), hidden: form.type === 'income' },
        { label: 'Income', categories: ledger.categoriesOf('income'), hidden: form.type === 'expense' },
    ].filter((group) => !group.hidden && group.categories.length > 0),
);
</script>

<template>
    <PageHeader title="Transactions">
        <BaseButton
            variant="secondary"
            :loading="exporting"
            @click="exportCsv(filters, `transactions-${today()}.csv`)"
        >
            <Download v-if="!exporting" class="size-4" aria-hidden="true" />
            Export CSV
        </BaseButton>
    </PageHeader>

    <form
        class="mb-4 grid grid-cols-2 items-start gap-3 rounded-2xl border border-line bg-surface p-4 lg:grid-cols-5"
        role="search"
        @submit.prevent
    >
        <FormField v-slot="{ control }" label="Description" class="col-span-2 lg:col-span-1">
            <input
                v-model="form.search"
                v-bind="control"
                type="search"
                maxlength="100"
                placeholder="Search"
                class="field"
            />
        </FormField>
        <FormField v-slot="{ control }" label="Type">
            <select v-model="form.type" v-bind="control" class="field">
                <option value="">All types</option>
                <option value="expense">Expenses</option>
                <option value="income">Income</option>
            </select>
        </FormField>
        <FormField v-slot="{ control }" label="Category">
            <select v-model="form.category" v-bind="control" class="field">
                <option value="">All categories</option>
                <option value="none">Uncategorized</option>
                <optgroup v-for="group in categoryGroups" :key="group.label" :label="group.label">
                    <option
                        v-for="category in group.categories"
                        :key="category.id"
                        :value="String(category.id)"
                    >
                        {{ category.name }}
                    </option>
                </optgroup>
            </select>
        </FormField>
        <FormField v-slot="{ control }" label="From">
            <input
                v-model="form.from"
                v-bind="control"
                type="date"
                :max="form.to || undefined"
                class="field"
            />
        </FormField>
        <FormField v-slot="{ control }" label="To">
            <input
                v-model="form.to"
                v-bind="control"
                type="date"
                :min="form.from || undefined"
                class="field"
            />
        </FormField>
    </form>

    <QueryState :ready="!!data" :error="error" :loading="loading" @retry="reload">
        <BaseCard v-if="data">
            <div
                class="mb-2 flex flex-wrap items-center justify-between gap-x-6 gap-y-1 border-b border-line pb-3 text-sm"
            >
                <p class="text-muted">
                    {{ data.meta.total }} {{ data.meta.total === 1 ? 'transaction' : 'transactions' }}
                    <button
                        v-if="isFiltered"
                        type="button"
                        class="ml-2 font-semibold text-brand hover:underline"
                        @click="reset"
                    >
                        Clear filters
                    </button>
                </p>
                <p class="flex flex-wrap gap-x-5 text-muted tabular-nums">
                    <span
                        >Income
                        <b class="font-semibold text-ink">{{ money(data.meta.totals.income_cents) }}</b></span
                    >
                    <span
                        >Expenses
                        <b class="font-semibold text-ink">{{
                            money(data.meta.totals.expense_cents)
                        }}</b></span
                    >
                </p>
            </div>
            <TransactionList
                v-if="data.data.length"
                :transactions="data.data"
                deletable
                @edit="(transaction) => (editing = transaction)"
                @remove="(transaction) => (deleting = transaction)"
            />
            <EmptyState
                v-else
                :icon="SearchX"
                :title="isFiltered ? 'Nothing matches these filters' : 'No transactions yet'"
                :description="
                    isFiltered
                        ? 'Try a wider date range or another category.'
                        : 'Add your first income or expense.'
                "
            />
            <BasePagination :meta="data.meta" class="mt-3 border-t border-line pt-3" @change="goToPage" />
        </BaseCard>
    </QueryState>

    <TransactionForm v-if="editing" :transaction="editing" @close="editing = null" />
    <DeleteTransactionDialog v-if="deleting" :transaction="deleting" @close="deleting = null" />
</template>
