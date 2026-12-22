<script setup lang="ts">
import { CloudOff } from '@lucide/vue';
import BaseButton from './BaseButton.vue';
import EmptyState from './EmptyState.vue';

/** Shows a placeholder or an error until the first data arrives, then the content. */
defineProps<{ ready: boolean; error: string | null; loading: boolean }>();

const emit = defineEmits<{ retry: [] }>();
</script>

<template>
    <div
        v-if="error"
        role="alert"
        class="rounded-2xl border border-line bg-surface"
        :class="{ 'mb-4': ready }"
    >
        <EmptyState :icon="CloudOff" title="The data could not be loaded" :description="error">
            <BaseButton variant="secondary" :loading="loading" @click="emit('retry')">Try again</BaseButton>
        </EmptyState>
    </div>
    <div v-if="ready" :aria-busy="loading" class="transition-opacity" :class="{ 'opacity-60': loading }">
        <slot />
    </div>
    <div v-else-if="!error" role="status" class="space-y-4">
        <span class="sr-only">Loading</span>
        <div
            v-for="height in ['h-28', 'h-64', 'h-40']"
            :key="height"
            :class="height"
            class="animate-pulse rounded-2xl bg-sunken"
        />
    </div>
</template>
