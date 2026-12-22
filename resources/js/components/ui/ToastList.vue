<script setup lang="ts">
import { useToastStore, type ToastKind } from '@/stores/toasts';
import { CircleAlert, CircleCheck, TriangleAlert, X } from '@lucide/vue';
import { nextTick, useTemplateRef, watch, type Component } from 'vue';

const store = useToastStore();
const list = useTemplateRef('list');

// A popover lives in the top layer of the browser, above open dialogs. Showing it again
// for each new message puts it on top of a dialog that was opened in the meantime.
watch(
    () => store.toasts.at(-1)?.id,
    async (id) => {
        await nextTick();
        list.value?.hidePopover();

        if (id !== undefined) {
            list.value?.showPopover();
        }
    },
);

const STYLES: Record<ToastKind, { icon: Component; color: string }> = {
    success: { icon: CircleCheck, color: 'text-positive' },
    warning: { icon: TriangleAlert, color: 'text-warning' },
    error: { icon: CircleAlert, color: 'text-danger' },
};
</script>

<template>
    <div
        ref="list"
        popover="manual"
        aria-live="polite"
        class="inset-x-4 top-20 bottom-auto m-0 w-auto flex-col gap-2 bg-transparent open:flex sm:top-auto sm:right-6 sm:bottom-6 sm:left-auto sm:w-96"
    >
        <div
            v-for="toast in store.toasts"
            :key="toast.id"
            class="flex w-full items-start gap-3 rounded-xl border border-line bg-surface p-3.5 text-sm shadow-lg"
        >
            <component
                :is="STYLES[toast.kind].icon"
                class="mt-px size-5 shrink-0"
                :class="STYLES[toast.kind].color"
                aria-hidden="true"
            />
            <p class="flex-1">{{ toast.message }}</p>
            <button
                type="button"
                aria-label="Dismiss"
                class="text-muted hover:text-ink"
                @click="store.dismiss(toast.id)"
            >
                <X class="size-4" aria-hidden="true" />
            </button>
        </div>
    </div>
</template>
