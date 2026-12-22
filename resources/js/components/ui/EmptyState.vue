<script setup lang="ts">
import type { Component } from 'vue';

defineProps<{ icon: Component; title: string; description?: string }>();
</script>

<template>
    <div class="flex flex-col items-center px-4 py-10 text-center">
        <component :is="icon" class="mb-3 size-7 text-muted" aria-hidden="true" />
        <p class="font-medium">{{ title }}</p>
        <p v-if="description" class="mt-1 max-w-sm text-sm text-muted">{{ description }}</p>
        <div v-if="$slots.default" class="mt-4"><slot /></div>
    </div>
</template>
