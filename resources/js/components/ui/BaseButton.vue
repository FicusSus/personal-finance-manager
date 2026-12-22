<script setup lang="ts">
import { LoaderCircle } from '@lucide/vue';

const {
    variant = 'primary',
    type = 'button',
    loading = false,
} = defineProps<{
    variant?: 'primary' | 'secondary' | 'danger' | 'ghost';
    type?: 'button' | 'submit';
    loading?: boolean;
}>();

const VARIANTS = {
    primary: 'bg-brand text-on-brand hover:bg-brand-hover',
    secondary: 'border border-line bg-surface text-ink hover:bg-sunken',
    danger: 'bg-danger-fill text-white hover:brightness-90',
    ghost: 'text-muted hover:bg-sunken hover:text-ink',
};
</script>

<template>
    <button
        :type="type"
        :disabled="loading"
        :aria-busy="loading"
        class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg px-3.5 py-2 text-sm font-semibold whitespace-nowrap transition-colors disabled:opacity-60"
        :class="VARIANTS[variant]"
    >
        <LoaderCircle v-if="loading" class="size-4 animate-spin" aria-hidden="true" />
        <slot />
    </button>
</template>
