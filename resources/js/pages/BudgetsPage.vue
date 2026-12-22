<script setup lang="ts">
import { budgetsApi } from '@/api';
import BudgetForm from '@/components/BudgetForm.vue';
import BaseButton from '@/components/ui/BaseButton.vue';
import BaseCard from '@/components/ui/BaseCard.vue';
import BasePagination from '@/components/ui/BasePagination.vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import IconButton from '@/components/ui/IconButton.vue';
import PageHeader from '@/components/ui/PageHeader.vue';
import QueryState from '@/components/ui/QueryState.vue';
import UsageBar from '@/components/UsageBar.vue';
import { useQuery } from '@/composables/useQuery';
import { useSubmit } from '@/composables/useSubmit';
import { useLedgerStore } from '@/stores/ledger';
import { useToastStore } from '@/stores/toasts';
import type { Budget } from '@/types';
import { currentMonth, formatMonth, shiftMonth } from '@/utils/dates';
import { Pencil, Plus, Target, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';

const ledger = useLedgerStore();
const toasts = useToastStore();
const { processing, submit } = useSubmit();

const page = ref(1);
const { data, error, loading, reload } = useQuery(
    async (signal) => {
        const result = await budgetsApi.list({ page: page.value }, signal);
        page.value = Math.min(page.value, result.meta.last_page);

        return result;
    },
    [page],
);

const creating = ref(false);
const editing = ref<Budget | null>(null);
const deleting = ref<Budget | null>(null);

const latest = computed(() => data.value?.data[0]);

/** The current month, or the month after the latest budget if the current one is taken. */
const nextMonth = computed(() =>
    latest.value && latest.value.month >= currentMonth() ? shiftMonth(latest.value.month, 1) : currentMonth(),
);

async function remove(budget: Budget): Promise<void> {
    if (await submit(() => budgetsApi.remove(budget.id))) {
        toasts.show('success', 'Budget deleted.');
        ledger.markChanged();
        deleting.value = null;
    }
}
</script>

<template>
    <PageHeader title="Budgets">
        <BaseButton variant="secondary" :disabled="!data" @click="creating = true">
            <Plus class="size-4" aria-hidden="true" />
            New budget
        </BaseButton>
    </PageHeader>

    <QueryState :ready="!!data" :error="error" :loading="loading" @retry="reload">
        <div v-if="data" class="space-y-4">
            <BaseCard v-if="data.data.length === 0">
                <EmptyState
                    :icon="Target"
                    title="No budgets yet"
                    description="Set a monthly limit, divide it between categories and get a warning before you reach it."
                />
            </BaseCard>
            <BaseCard v-for="budget in data.data" :key="budget.id" :title="formatMonth(budget.month)">
                <template #action>
                    <div class="-mr-2 flex">
                        <IconButton
                            :icon="Pencil"
                            :label="`Edit budget for ${formatMonth(budget.month)}`"
                            @click="editing = budget"
                        />
                        <IconButton
                            :icon="Trash2"
                            :label="`Delete budget for ${formatMonth(budget.month)}`"
                            @click="deleting = budget"
                        />
                    </div>
                </template>
                <UsageBar label="Whole month" :usage="budget.usage" />
                <div
                    v-if="budget.limits.length"
                    class="mt-5 grid gap-x-10 gap-y-5 border-t border-line pt-5 md:grid-cols-2"
                >
                    <UsageBar
                        v-for="limit in budget.limits"
                        :key="limit.category.id"
                        :label="limit.category.name"
                        :usage="limit.usage"
                    />
                </div>
            </BaseCard>
            <BasePagination :meta="data.meta" @change="(number) => (page = number)" />
        </div>
    </QueryState>

    <BudgetForm v-if="creating" :template="latest" :month="nextMonth" @close="creating = false" />
    <BudgetForm v-if="editing" :budget="editing" @close="editing = null" />
    <ConfirmDialog
        v-if="deleting"
        title="Delete budget?"
        confirm-label="Delete budget"
        :processing="processing"
        @confirm="remove(deleting)"
        @close="deleting = null"
    >
        The limits for {{ formatMonth(deleting.month) }} will be removed. Your transactions stay unchanged.
    </ConfirmDialog>
</template>
