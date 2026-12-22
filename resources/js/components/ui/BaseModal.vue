<script setup lang="ts">
import { X } from '@lucide/vue';
import { onMounted, useId, useTemplateRef } from 'vue';
import IconButton from './IconButton.vue';

/** Rendered with v-if by the parent, so the content starts fresh on every opening. */
defineProps<{ title: string }>();

const emit = defineEmits<{ close: [] }>();

const titleId = useId();
const dialog = useTemplateRef('dialog');

// showModal provides the focus trap, the backdrop and closing with Escape.
onMounted(() => dialog.value?.showModal());
</script>

<template>
    <dialog
        ref="dialog"
        :aria-labelledby="titleId"
        class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-lg overflow-y-auto rounded-2xl border border-line bg-surface p-0 text-ink shadow-2xl backdrop:bg-black/50"
        @cancel.prevent="emit('close')"
        @mousedown.self="emit('close')"
    >
        <div class="p-5 sm:p-6">
            <header class="mb-5 flex items-center justify-between gap-4">
                <h2 :id="titleId" class="text-lg font-semibold">{{ title }}</h2>
                <IconButton :icon="X" label="Close" class="-mr-2" @click="emit('close')" />
            </header>
            <slot />
        </div>
    </dialog>
</template>
