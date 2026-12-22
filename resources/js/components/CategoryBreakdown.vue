<script setup lang="ts">
import { useMoney } from '@/composables/useMoney';
import type { CategoryTotal } from '@/types';
import CategoryIcon from './CategoryIcon.vue';

defineProps<{ breakdown: CategoryTotal[] }>();

const { money } = useMoney();
</script>

<template>
    <ul class="space-y-4">
        <li
            v-for="item in breakdown"
            :key="item.category?.id ?? 'uncategorized'"
            class="flex items-center gap-3 text-sm"
        >
            <CategoryIcon :category="item.category" />
            <div class="min-w-0 flex-1">
                <div class="flex justify-between gap-3">
                    <span class="truncate font-medium">{{ item.category?.name ?? 'Uncategorized' }}</span>
                    <span class="font-medium tabular-nums">{{ money(item.amount_cents) }}</span>
                </div>
                <div class="my-1.5 h-1.5 overflow-hidden rounded-full bg-sunken" aria-hidden="true">
                    <div
                        class="h-full rounded-full bg-other"
                        :style="{ width: `${item.percentage}%`, backgroundColor: item.category?.color }"
                    />
                </div>
                <div class="flex justify-between gap-3 text-muted">
                    <span>
                        {{ item.transaction_count }}
                        {{ item.transaction_count === 1 ? 'transaction' : 'transactions' }}
                    </span>
                    <span class="tabular-nums">{{ item.percentage }}%</span>
                </div>
            </div>
        </li>
    </ul>
</template>
