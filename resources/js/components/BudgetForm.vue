<script setup lang="ts">
import { budgetsApi } from '@/api';
import { useMoney } from '@/composables/useMoney';
import { useSubmit } from '@/composables/useSubmit';
import { useLedgerStore } from '@/stores/ledger';
import { useToastStore } from '@/stores/toasts';
import type { Budget } from '@/types';
import { formatMonth } from '@/utils/dates';
import { isAmount } from '@/utils/money';
import { computed, reactive, ref } from 'vue';
import MoneyInput from './MoneyInput.vue';
import BaseButton from './ui/BaseButton.vue';
import BaseModal from './ui/BaseModal.vue';
import FormField from './ui/FormField.vue';

const {
    budget,
    template,
    month = '',
} = defineProps<{
    /** The budget to edit. Without it the form creates a new one. */
    budget?: Budget;
    /** An earlier budget whose limits are copied into a new one. */
    template?: Budget;
    month?: string;
}>();

const emit = defineEmits<{ close: [] }>();

const DEFAULT_THRESHOLD = 80;

const ledger = useLedgerStore();
const toasts = useToastStore();
const { money } = useMoney();
const { processing, errors, submit } = useSubmit();

const source = budget ?? template;
const categories = ledger.categoriesOf('expense');

const form = reactive({
    month: budget?.month ?? month,
    limit_cents: source?.usage.limit_cents ?? null,
    alert_threshold: source?.alert_threshold ?? DEFAULT_THRESHOLD,
});

const limits = ref<Record<number, number | null>>(
    Object.fromEntries(
        categories.map(({ id }) => [
            id,
            source?.limits.find((limit) => limit.category.id === id)?.usage.limit_cents ?? null,
        ]),
    ),
);

const allocated = computed(() =>
    Object.values(limits.value).reduce<number>((sum, cents) => sum + (cents || 0), 0),
);
const unallocated = computed(() => (form.limit_cents || 0) - allocated.value);
const limitsError = computed(
    () => Object.entries(errors.value).find(([field]) => field.startsWith('limits'))?.[1],
);

async function save(): Promise<void> {
    if (!isAmount(form.limit_cents)) {
        errors.value = { limit_cents: 'Enter a limit greater than zero.' };

        return;
    }

    if (Object.values(limits.value).some(Number.isNaN)) {
        errors.value = { limits: 'Some category limits are not valid amounts, for example 250.00.' };

        return;
    }

    const payload = {
        limit_cents: form.limit_cents,
        alert_threshold: form.alert_threshold,
        limits: categories.flatMap(({ id }) => {
            const cents = limits.value[id];

            return cents ? [{ category_id: id, limit_cents: cents }] : [];
        }),
    };

    const succeeded = await submit(() =>
        budget ? budgetsApi.update(budget.id, payload) : budgetsApi.create({ ...payload, month: form.month }),
    );

    if (succeeded) {
        toasts.show('success', budget ? 'Budget updated.' : 'Budget created.');
        ledger.markChanged();
        emit('close');
    }
}
</script>

<template>
    <BaseModal
        :title="budget ? `Budget for ${formatMonth(budget.month)}` : 'New budget'"
        @close="emit('close')"
    >
        <form class="space-y-5" novalidate @submit.prevent="save">
            <p v-if="template && !budget" class="text-sm text-muted">
                Limits are copied from {{ formatMonth(template.month) }}. Adjust them as needed.
            </p>
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField v-if="!budget" v-slot="{ control }" label="Month" :error="errors.month">
                    <input
                        v-model="form.month"
                        v-bind="control"
                        type="month"
                        placeholder="YYYY-MM"
                        class="field"
                    />
                </FormField>
                <FormField v-slot="{ control }" label="Monthly limit" :error="errors.limit_cents">
                    <MoneyInput v-model="form.limit_cents" v-bind="control" />
                </FormField>
                <FormField
                    v-slot="{ control }"
                    :label="`Warn me at ${form.alert_threshold}% of a limit`"
                    :error="errors.alert_threshold"
                    class="sm:col-span-full"
                >
                    <input
                        v-model.number="form.alert_threshold"
                        v-bind="control"
                        type="range"
                        min="50"
                        max="100"
                        step="5"
                        class="w-full accent-brand"
                    />
                </FormField>
            </div>
            <fieldset>
                <legend class="mb-1 text-sm font-medium">Category limits</legend>
                <p class="mb-3 text-sm text-muted">
                    Leave a field empty to track the category only in the total.
                </p>
                <div v-if="categories.length" class="space-y-2">
                    <label
                        v-for="category in categories"
                        :key="category.id"
                        class="grid grid-cols-[1fr_10rem] items-center gap-3 text-sm"
                    >
                        <span class="truncate">{{ category.name }}</span>
                        <MoneyInput v-model="limits[category.id]!" />
                    </label>
                </div>
                <p v-else class="text-sm text-muted">Create an expense category to set limits for it.</p>
                <p
                    v-if="isAmount(form.limit_cents) && allocated > 0"
                    class="mt-3 text-sm"
                    :class="unallocated < 0 ? 'text-danger' : 'text-muted'"
                >
                    {{
                        unallocated < 0
                            ? `Category limits exceed the monthly limit by ${money(-unallocated)}.`
                            : `${money(unallocated)} is not assigned to a category.`
                    }}
                </p>
                <p v-if="limitsError" class="mt-1.5 text-sm text-danger" role="alert">{{ limitsError }}</p>
            </fieldset>
            <div class="flex justify-end gap-2">
                <BaseButton variant="secondary" @click="emit('close')">Cancel</BaseButton>
                <BaseButton type="submit" :loading="processing">
                    {{ budget ? 'Save changes' : 'Create budget' }}
                </BaseButton>
            </div>
        </form>
    </BaseModal>
</template>
