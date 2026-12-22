<script setup lang="ts">
import { useMoney } from '@/composables/useMoney';
import type { BudgetStatus, Usage } from '@/types';
import { CircleAlert, CircleCheck, TriangleAlert } from '@lucide/vue';
import { computed, type Component } from 'vue';

const { usage } = defineProps<{ label: string; usage: Usage }>();

const { money } = useMoney();

/** Status is never shown by color alone: it always has an icon and a text. */
const STATUSES: Record<BudgetStatus, { bar: string; text: string; icon: Component; label: string }> = {
    on_track: { bar: 'bg-brand', text: 'text-muted', icon: CircleCheck, label: 'On track' },
    warning: {
        bar: 'bg-warning-fill',
        text: 'text-warning',
        icon: TriangleAlert,
        label: 'Close to the limit',
    },
    exceeded: { bar: 'bg-danger-fill', text: 'text-danger', icon: CircleAlert, label: 'Over the limit' },
};

const status = computed(() => STATUSES[usage.status]);
const statusLabel = computed(() => (usage.remaining_cents === 0 ? 'Limit reached' : status.value.label));
const remaining = computed(() =>
    usage.remaining_cents >= 0
        ? `${money(usage.remaining_cents)} left`
        : `${money(-usage.remaining_cents)} over`,
);
</script>

<template>
    <div>
        <div class="mb-1.5 flex flex-wrap items-baseline justify-between gap-x-3 text-sm">
            <span class="font-medium">{{ label }}</span>
            <span class="text-muted tabular-nums">
                <span class="font-medium text-ink">{{ money(usage.spent_cents) }}</span> of
                {{ money(usage.limit_cents) }}
            </span>
        </div>
        <div
            role="progressbar"
            :aria-label="`${label} budget usage`"
            :aria-valuenow="Math.min(usage.percentage, 100)"
            aria-valuemin="0"
            aria-valuemax="100"
            :aria-valuetext="`${usage.percentage}% used, ${statusLabel}`"
            class="h-2 overflow-hidden rounded-full bg-sunken"
        >
            <div
                class="h-full rounded-full"
                :class="status.bar"
                :style="{ width: `${Math.min(usage.percentage, 100)}%` }"
            />
        </div>
        <div class="mt-1.5 flex justify-between gap-3 text-sm" :class="status.text">
            <span class="flex items-center gap-1.5">
                <component :is="status.icon" class="size-4 shrink-0" aria-hidden="true" />
                {{ statusLabel }} · {{ usage.percentage }}%
            </span>
            <span class="tabular-nums">{{ remaining }}</span>
        </div>
    </div>
</template>
