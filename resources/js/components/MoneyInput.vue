<script setup lang="ts">
import { useAuthStore } from '@/stores/auth';
import { centsToInput, parseMoney } from '@/utils/money';
import { ref } from 'vue';

defineOptions({ inheritAttrs: false });

/** The amount in cents: null when the field is empty, NaN when the text is not a valid amount. */
const cents = defineModel<number | null>({ required: true });

const auth = useAuthStore();
const text = ref(cents.value === null ? '' : centsToInput(cents.value));

function update(value: string): void {
    text.value = value;
    cents.value = value.trim() === '' ? null : (parseMoney(value) ?? NaN);
}
</script>

<template>
    <div class="relative">
        <input
            :aria-invalid="Number.isNaN(cents) || undefined"
            v-bind="$attrs"
            :value="text"
            type="text"
            inputmode="decimal"
            autocomplete="off"
            placeholder="0.00"
            class="field pr-14 tabular-nums"
            @input="update(($event.target as HTMLInputElement).value)"
        />
        <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-sm text-muted">
            {{ auth.currency }}
        </span>
    </div>
</template>
