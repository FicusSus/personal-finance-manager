<script setup lang="ts">
import { computed, useId } from 'vue';

const { error, hint } = defineProps<{ label: string; error?: string; hint?: string }>();

const id = useId();
const messageId = `${id}-message`;

/** Attributes that connect the control in the slot with its label and message. */
const control = computed(() => ({
    id,
    'aria-invalid': error ? true : undefined,
    'aria-describedby': error || hint ? messageId : undefined,
}));
</script>

<template>
    <div class="min-w-0">
        <label :for="id" class="mb-1.5 block text-sm font-medium">{{ label }}</label>
        <slot :control="control" />
        <p v-if="error" :id="messageId" class="mt-1.5 text-sm text-danger" role="alert">{{ error }}</p>
        <p v-else-if="hint" :id="messageId" class="mt-1.5 text-sm text-muted">{{ hint }}</p>
    </div>
</template>
