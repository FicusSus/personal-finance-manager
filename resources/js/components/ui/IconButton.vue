<script setup lang="ts">
import type { Component } from 'vue';

defineProps<{ icon: Component; label: string }>();
</script>

<template>
    <button
        type="button"
        :aria-label="label"
        :title="label"
        class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg text-muted transition-colors hover:bg-sunken hover:text-ink disabled:pointer-events-none disabled:opacity-40"
    >
        <component :is="icon" class="size-4.5" aria-hidden="true" />
    </button>
</template>
