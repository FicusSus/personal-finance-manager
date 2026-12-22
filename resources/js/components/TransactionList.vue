<script setup lang="ts">
import { useMoney } from '@/composables/useMoney';
import type { Transaction } from '@/types';
import { formatDate } from '@/utils/dates';
import { Trash2 } from '@lucide/vue';
import CategoryIcon from './CategoryIcon.vue';
import IconButton from './ui/IconButton.vue';

defineProps<{ transactions: Transaction[]; deletable?: boolean }>();

const emit = defineEmits<{ edit: [transaction: Transaction]; remove: [transaction: Transaction] }>();

const { money } = useMoney();

const title = ({ description, category, type }: Transaction): string =>
    description || category?.name || (type === 'income' ? 'Income' : 'Expense');
</script>

<template>
    <ul class="divide-y divide-line">
        <li v-for="transaction in transactions" :key="transaction.id" class="flex items-center gap-1">
            <button
                type="button"
                class="-mx-2 flex min-w-0 flex-1 items-center gap-3 rounded-lg px-2 py-3 text-left transition-colors hover:bg-sunken/60"
                @click="emit('edit', transaction)"
            >
                <CategoryIcon :category="transaction.category" />
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm font-medium">{{ title(transaction) }}</span>
                    <span class="block truncate text-sm text-muted">
                        {{ transaction.category?.name ?? 'Uncategorized' }} ·
                        {{ formatDate(transaction.occurred_on) }}
                    </span>
                </span>
                <span
                    class="text-sm font-semibold whitespace-nowrap tabular-nums"
                    :class="{ 'text-positive': transaction.type === 'income' }"
                >
                    {{ transaction.type === 'income' ? '+' : '−' }}{{ money(transaction.amount_cents) }}
                </span>
            </button>
            <IconButton
                v-if="deletable"
                :icon="Trash2"
                :label="`Delete ${title(transaction)}`"
                class="-mr-2 ml-2"
                @click="emit('remove', transaction)"
            />
        </li>
    </ul>
</template>
