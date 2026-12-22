<script setup lang="ts" generic="T extends string">
defineProps<{ label: string; options: { value: T; label: string }[] }>();

const selected = defineModel<T>({ required: true });
</script>

<template>
    <div role="group" :aria-label="label" class="inline-flex rounded-lg bg-sunken p-1">
        <button
            v-for="option in options"
            :key="option.value"
            type="button"
            :aria-pressed="selected === option.value"
            class="min-h-8 flex-1 rounded-md px-3.5 text-sm font-medium whitespace-nowrap transition-colors"
            :class="selected === option.value ? 'bg-surface text-ink shadow-sm' : 'text-muted hover:text-ink'"
            @click="selected = option.value"
        >
            {{ option.label }}
        </button>
    </div>
</template>
