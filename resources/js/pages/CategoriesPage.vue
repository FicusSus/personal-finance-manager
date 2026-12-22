<script setup lang="ts">
import { categoriesApi } from '@/api';
import CategoryForm from '@/components/CategoryForm.vue';
import CategoryIcon from '@/components/CategoryIcon.vue';
import BaseButton from '@/components/ui/BaseButton.vue';
import BaseCard from '@/components/ui/BaseCard.vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import IconButton from '@/components/ui/IconButton.vue';
import PageHeader from '@/components/ui/PageHeader.vue';
import QueryState from '@/components/ui/QueryState.vue';
import { useQuery } from '@/composables/useQuery';
import { useSubmit } from '@/composables/useSubmit';
import { useLedgerStore } from '@/stores/ledger';
import { useToastStore } from '@/stores/toasts';
import type { Category, TransactionType } from '@/types';
import { Pencil, Plus, Tags, Trash2 } from '@lucide/vue';
import { ref } from 'vue';

const ledger = useLedgerStore();
const toasts = useToastStore();
const { processing, submit } = useSubmit();

// Refreshes the transaction counts, which change outside this page.
const { error, loading, reload } = useQuery(ledger.loadCategories);

const GROUPS: { type: TransactionType; title: string }[] = [
    { type: 'expense', title: 'Expense categories' },
    { type: 'income', title: 'Income categories' },
];

const form = ref<{ type: TransactionType; category?: Category } | null>(null);
const deleting = ref<Category | null>(null);

const usage = (count = 0): string => `${count} ${count === 1 ? 'transaction' : 'transactions'}`;

async function remove(category: Category): Promise<void> {
    if (await submit(() => categoriesApi.remove(category.id))) {
        toasts.show('success', `Category "${category.name}" deleted.`);
        ledger.markChanged();
        deleting.value = null;
    }
}
</script>

<template>
    <PageHeader title="Categories" />

    <QueryState :ready="ledger.categoriesLoaded" :error="error" :loading="loading" @retry="reload">
        <div class="grid items-start gap-4 lg:grid-cols-2">
            <BaseCard v-for="group in GROUPS" :key="group.type" :title="group.title">
                <template #action>
                    <BaseButton variant="secondary" @click="form = { type: group.type }">
                        <Plus class="size-4" aria-hidden="true" />
                        Add
                    </BaseButton>
                </template>
                <ul v-if="ledger.categoriesOf(group.type).length" class="divide-y divide-line">
                    <li
                        v-for="category in ledger.categoriesOf(group.type)"
                        :key="category.id"
                        class="flex items-center gap-3 py-2.5"
                    >
                        <CategoryIcon :category="category" />
                        <div class="min-w-0 flex-1 text-sm">
                            <p class="truncate font-medium">{{ category.name }}</p>
                            <p class="text-muted">{{ usage(category.transactions_count) }}</p>
                        </div>
                        <div class="-mr-2 flex">
                            <IconButton
                                :icon="Pencil"
                                :label="`Edit ${category.name}`"
                                @click="form = { type: group.type, category }"
                            />
                            <IconButton
                                :icon="Trash2"
                                :label="`Delete ${category.name}`"
                                @click="deleting = category"
                            />
                        </div>
                    </li>
                </ul>
                <EmptyState v-else :icon="Tags" title="No categories yet" />
            </BaseCard>
        </div>
    </QueryState>

    <CategoryForm v-if="form" :type="form.type" :category="form.category" @close="form = null" />
    <ConfirmDialog
        v-if="deleting"
        :title="`Delete “${deleting.name}”?`"
        confirm-label="Delete category"
        :processing="processing"
        @confirm="remove(deleting)"
        @close="deleting = null"
    >
        Its {{ usage(deleting.transactions_count) }} will stay in your history as uncategorized. Budget limits
        set for this category will be removed.
    </ConfirmDialog>
</template>
