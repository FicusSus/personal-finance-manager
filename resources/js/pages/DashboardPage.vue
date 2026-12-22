<script setup lang="ts">
import { reportsApi } from '@/api';
import CategoryDoughnut from '@/components/charts/CategoryDoughnut.vue';
import IncomeExpenseChart from '@/components/charts/IncomeExpenseChart.vue';
import TransactionForm from '@/components/TransactionForm.vue';
import TransactionList from '@/components/TransactionList.vue';
import BaseCard from '@/components/ui/BaseCard.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import PageHeader from '@/components/ui/PageHeader.vue';
import PeriodPicker from '@/components/ui/PeriodPicker.vue';
import QueryState from '@/components/ui/QueryState.vue';
import StatTile from '@/components/ui/StatTile.vue';
import UsageBar from '@/components/UsageBar.vue';
import { useMoney } from '@/composables/useMoney';
import { useQuery } from '@/composables/useQuery';
import type { Transaction } from '@/types';
import { currentMonth, formatMonth, shiftMonth } from '@/utils/dates';
import { ArrowLeftRight, ChartPie, Target } from '@lucide/vue';
import { computed, ref } from 'vue';
import { RouterLink } from 'vue-router';

const MAX_BUDGET_LIMITS = 3;

const { money } = useMoney();
const month = ref(currentMonth());
const editing = ref<Transaction | null>(null);

const { data, error, loading, reload } = useQuery(
    (signal) => reportsApi.dashboard(month.value, signal),
    [month],
);

const previousMonth = computed(() => formatMonth(shiftMonth(month.value, -1)));

/** The categories closest to their limits. The API sorts limits by usage. */
const topLimits = computed(() => data.value?.budget?.limits.slice(0, MAX_BUDGET_LIMITS) ?? []);
</script>

<template>
    <PageHeader title="Dashboard">
        <PeriodPicker
            :label="formatMonth(month)"
            :is-current="month === currentMonth()"
            @shift="(offset) => (month = shiftMonth(month, offset))"
        />
    </PageHeader>

    <QueryState :ready="!!data" :error="error" :loading="loading" @retry="reload">
        <div v-if="data" class="space-y-4">
            <div class="grid grid-cols-2 gap-4 lg:grid-cols-[1.3fr_1fr_1fr_1fr]">
                <div class="col-span-2 rounded-2xl bg-forest p-5 text-white lg:col-span-1">
                    <p class="text-sm text-white/75">Current balance</p>
                    <p class="mt-1.5 text-3xl font-semibold tracking-tight break-words">
                        {{ money(data.all_time.net_cents) }}
                    </p>
                    <p class="mt-1 text-sm text-white/75">All income minus all expenses</p>
                </div>
                <StatTile
                    label="Total income"
                    mark-class="bg-income"
                    :value="money(data.totals.income_cents)"
                    :note="`${money(data.previous_totals.income_cents)} in ${previousMonth}`"
                />
                <StatTile
                    label="Total expenses"
                    mark-class="bg-expense"
                    :value="money(data.totals.expense_cents)"
                    :note="`${money(data.previous_totals.expense_cents)} in ${previousMonth}`"
                />
                <StatTile
                    class="col-span-2 lg:col-span-1"
                    :label="data.totals.net_cents < 0 ? 'Overspent' : 'Saved'"
                    :value="money(Math.abs(data.totals.net_cents))"
                    :note="`${money(data.previous_totals.net_cents)} in ${previousMonth}`"
                />
            </div>

            <div class="grid gap-4 lg:grid-cols-[1.4fr_1fr]">
                <BaseCard title="Income versus expenses">
                    <IncomeExpenseChart
                        :series="data.trend"
                        :description="`Income and expenses for six months up to ${formatMonth(data.month)}`"
                    />
                </BaseCard>
                <BaseCard title="Expense distribution">
                    <CategoryDoughnut
                        v-if="data.expense_distribution.length"
                        :breakdown="data.expense_distribution"
                        :total-cents="data.totals.expense_cents"
                        :description="`Expenses by category in ${formatMonth(data.month)}`"
                    />
                    <EmptyState
                        v-else
                        :icon="ChartPie"
                        :title="`No expenses in ${formatMonth(data.month)}`"
                    />
                </BaseCard>
            </div>

            <div class="grid gap-4 lg:grid-cols-[1.4fr_1fr]">
                <BaseCard title="Recent transactions">
                    <template #action>
                        <RouterLink
                            :to="{ name: 'transactions' }"
                            class="text-sm font-semibold text-brand hover:underline"
                        >
                            View all
                        </RouterLink>
                    </template>
                    <TransactionList
                        v-if="data.recent_transactions.length"
                        :transactions="data.recent_transactions"
                        @edit="(transaction) => (editing = transaction)"
                    />
                    <EmptyState
                        v-else
                        :icon="ArrowLeftRight"
                        title="No transactions yet"
                        description="Add your first income or expense to see it here."
                    />
                </BaseCard>
                <BaseCard title="Budget">
                    <template #action>
                        <RouterLink
                            :to="{ name: 'budgets' }"
                            class="text-sm font-semibold text-brand hover:underline"
                        >
                            Manage
                        </RouterLink>
                    </template>
                    <div v-if="data.budget" class="space-y-5">
                        <UsageBar label="Whole month" :usage="data.budget.usage" />
                        <UsageBar
                            v-for="limit in topLimits"
                            :key="limit.category.id"
                            :label="limit.category.name"
                            :usage="limit.usage"
                        />
                    </div>
                    <EmptyState
                        v-else
                        :icon="Target"
                        :title="`No budget for ${formatMonth(data.month)}`"
                        description="Set a monthly limit and get a warning before you reach it."
                    />
                </BaseCard>
            </div>
        </div>
    </QueryState>

    <TransactionForm v-if="editing" :transaction="editing" @close="editing = null" />
</template>
