<script setup lang="ts">
import { reportsApi } from '@/api';
import CategoryBreakdown from '@/components/CategoryBreakdown.vue';
import IncomeExpenseChart from '@/components/charts/IncomeExpenseChart.vue';
import ReportHistory from '@/components/ReportHistory.vue';
import BaseButton from '@/components/ui/BaseButton.vue';
import BaseCard from '@/components/ui/BaseCard.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import PageHeader from '@/components/ui/PageHeader.vue';
import PeriodPicker from '@/components/ui/PeriodPicker.vue';
import QueryState from '@/components/ui/QueryState.vue';
import SegmentedControl from '@/components/ui/SegmentedControl.vue';
import StatTile from '@/components/ui/StatTile.vue';
import { useCsvExport } from '@/composables/useCsvExport';
import { useMoney } from '@/composables/useMoney';
import { useQuery } from '@/composables/useQuery';
import type { TransactionType } from '@/types';
import { currentMonth, formatMonth, shiftMonth } from '@/utils/dates';
import { ChartColumn, Download } from '@lucide/vue';
import { computed, ref } from 'vue';

type ReportKind = 'monthly' | 'yearly';

const KINDS: { value: ReportKind; label: string }[] = [
    { value: 'monthly', label: 'Monthly' },
    { value: 'yearly', label: 'Yearly' },
];

const TYPES: { value: TransactionType; label: string }[] = [
    { value: 'expense', label: 'Expenses' },
    { value: 'income', label: 'Income' },
];

const { money } = useMoney();
const { exporting, exportCsv } = useCsvExport();

const kind = ref<ReportKind>('monthly');
const month = ref(currentMonth());
const year = ref(Number(currentMonth().slice(0, 4)));
const breakdownType = ref<TransactionType>('expense');

const isMonthly = computed(() => kind.value === 'monthly');
const period = computed(() => (isMonthly.value ? month.value : String(year.value)));
const periodLabel = computed(() => (isMonthly.value ? formatMonth(month.value) : String(year.value)));
const previousLabel = computed(() =>
    isMonthly.value ? formatMonth(shiftMonth(month.value, -1)) : String(year.value - 1),
);
const isCurrent = computed(() => currentMonth().startsWith(period.value));

const { data, error, loading, reload } = useQuery(
    (signal) =>
        isMonthly.value ? reportsApi.monthly(month.value, signal) : reportsApi.yearly(year.value, signal),
    [period],
);

const breakdown = computed(() =>
    breakdownType.value === 'expense' ? data.value?.expense_breakdown : data.value?.income_breakdown,
);
const range = computed(() => data.value && { date_from: data.value.date_from, date_to: data.value.date_to });

function shift(offset: number): void {
    if (isMonthly.value) {
        month.value = shiftMonth(month.value, offset);
    } else {
        year.value += offset;
    }
}
</script>

<template>
    <PageHeader title="Reports">
        <SegmentedControl v-model="kind" label="Report period" :options="KINDS" />
        <PeriodPicker :label="periodLabel" :is-current="isCurrent" @shift="shift" />
        <BaseButton
            variant="secondary"
            :loading="exporting"
            :disabled="!range"
            @click="range && exportCsv(range, `transactions-${period}.csv`)"
        >
            <Download v-if="!exporting" class="size-4" aria-hidden="true" />
            Export CSV
        </BaseButton>
    </PageHeader>

    <QueryState :ready="!!data" :error="error" :loading="loading" @retry="reload">
        <div v-if="data && range" class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-3">
                <StatTile
                    label="Income"
                    mark-class="bg-income"
                    :value="money(data.totals.income_cents)"
                    :note="`${money(data.previous_totals.income_cents)} in ${previousLabel}`"
                />
                <StatTile
                    label="Expenses"
                    mark-class="bg-expense"
                    :value="money(data.totals.expense_cents)"
                    :note="`${money(data.previous_totals.expense_cents)} in ${previousLabel}`"
                />
                <StatTile
                    label="Net result"
                    :value="money(data.totals.net_cents)"
                    :note="`${money(data.previous_totals.net_cents)} in ${previousLabel}`"
                />
            </div>

            <BaseCard :title="data.series.length > 12 ? 'Day by day' : 'Month by month'">
                <IncomeExpenseChart
                    :series="data.series"
                    :description="`Income and expenses from ${data.date_from} to ${data.date_to}`"
                />
            </BaseCard>

            <div class="grid items-start gap-4 lg:grid-cols-2">
                <BaseCard title="Category breakdown">
                    <template #action>
                        <SegmentedControl v-model="breakdownType" label="Breakdown type" :options="TYPES" />
                    </template>
                    <CategoryBreakdown v-if="breakdown?.length" :breakdown="breakdown" />
                    <EmptyState v-else :icon="ChartColumn" title="Nothing recorded in this period" />
                </BaseCard>
                <ReportHistory
                    :key="data.date_from + data.date_to"
                    :date-from="data.date_from"
                    :date-to="data.date_to"
                />
            </div>
        </div>
    </QueryState>
</template>
