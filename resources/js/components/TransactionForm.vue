<script setup lang="ts">
import { transactionsApi } from '@/api';
import { useBudgetAlerts } from '@/composables/useBudgetAlerts';
import { useSubmit } from '@/composables/useSubmit';
import { useLedgerStore } from '@/stores/ledger';
import { useToastStore } from '@/stores/toasts';
import type { Transaction, TransactionPayload, TransactionType } from '@/types';
import { today } from '@/utils/dates';
import { isAmount } from '@/utils/money';
import { computed, reactive, watch } from 'vue';
import MoneyInput from './MoneyInput.vue';
import BaseButton from './ui/BaseButton.vue';
import BaseModal from './ui/BaseModal.vue';
import FormField from './ui/FormField.vue';
import SegmentedControl from './ui/SegmentedControl.vue';

const { transaction } = defineProps<{ transaction?: Transaction }>();

const emit = defineEmits<{ close: [] }>();

const ledger = useLedgerStore();
const toasts = useToastStore();
const budgetAlerts = useBudgetAlerts();
const { processing, errors, submit } = useSubmit();

const TYPES: { value: TransactionType; label: string }[] = [
    { value: 'expense', label: 'Expense' },
    { value: 'income', label: 'Income' },
];

const form = reactive<TransactionPayload>({
    type: transaction?.type ?? 'expense',
    category_id: transaction?.category?.id ?? null,
    amount_cents: transaction?.amount_cents ?? null,
    description: transaction?.description ?? '',
    occurred_on: transaction?.occurred_on ?? today(),
});

const categories = computed(() => ledger.categoriesOf(form.type));

// A category belongs to one type, so it cannot stay selected after switching.
watch(
    () => form.type,
    () => (form.category_id = null),
);

async function save(): Promise<void> {
    if (!isAmount(form.amount_cents)) {
        errors.value = { amount_cents: 'Enter an amount greater than zero, for example 12.50.' };

        return;
    }

    let saved: Transaction | undefined;
    const succeeded = await submit(async () => {
        saved = transaction
            ? await transactionsApi.update(transaction.id, form)
            : await transactionsApi.create(form);
    });

    if (succeeded && saved) {
        toasts.show('success', transaction ? 'Transaction updated.' : 'Transaction added.');
        ledger.markChanged();
        emit('close');
        void budgetAlerts.check(saved);
    }
}
</script>

<template>
    <BaseModal :title="transaction ? 'Edit transaction' : 'New transaction'" @close="emit('close')">
        <form class="space-y-4" novalidate @submit.prevent="save">
            <SegmentedControl
                v-model="form.type"
                label="Transaction type"
                :options="TYPES"
                class="flex w-full"
            />
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField v-slot="{ control }" label="Amount" :error="errors.amount_cents">
                    <MoneyInput v-model="form.amount_cents" v-bind="control" autofocus />
                </FormField>
                <FormField v-slot="{ control }" label="Date" :error="errors.occurred_on">
                    <input
                        v-model="form.occurred_on"
                        v-bind="control"
                        type="date"
                        :max="today()"
                        class="field"
                    />
                </FormField>
            </div>
            <FormField v-slot="{ control }" label="Category" :error="errors.category_id">
                <select v-model="form.category_id" v-bind="control" class="field">
                    <option :value="null">No category</option>
                    <option v-for="category in categories" :key="category.id" :value="category.id">
                        {{ category.name }}
                    </option>
                </select>
            </FormField>
            <FormField v-slot="{ control }" label="Description" :error="errors.description">
                <input
                    v-model="form.description"
                    v-bind="control"
                    type="text"
                    maxlength="255"
                    placeholder="Optional"
                    class="field"
                />
            </FormField>
            <div class="flex justify-end gap-2 pt-2">
                <BaseButton variant="secondary" @click="emit('close')">Cancel</BaseButton>
                <BaseButton type="submit" :loading="processing">
                    {{ transaction ? 'Save changes' : 'Add transaction' }}
                </BaseButton>
            </div>
        </form>
    </BaseModal>
</template>
