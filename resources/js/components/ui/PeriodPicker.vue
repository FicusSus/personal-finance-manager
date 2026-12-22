<script setup lang="ts">
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import IconButton from './IconButton.vue';

defineProps<{ label: string; isCurrent: boolean }>();

/** Moves by whole periods: -1 is the previous one, 1 the next one. */
const emit = defineEmits<{ shift: [offset: number] }>();
</script>

<template>
    <div class="inline-flex items-center rounded-lg border border-line bg-surface">
        <IconButton :icon="ChevronLeft" label="Previous period" @click="emit('shift', -1)" />
        <span class="min-w-32 px-1 text-center text-sm font-semibold" aria-live="polite">{{ label }}</span>
        <IconButton
            :icon="ChevronRight"
            label="Next period"
            :disabled="isCurrent"
            @click="emit('shift', 1)"
        />
    </div>
</template>
