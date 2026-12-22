import { defineStore } from 'pinia';
import { ref } from 'vue';

export type ToastKind = 'success' | 'warning' | 'error';

export interface Toast {
    id: number;
    kind: ToastKind;
    message: string;
}

const DURATION_MS: Record<ToastKind, number> = { success: 3500, warning: 8000, error: 8000 };

export const useToastStore = defineStore('toasts', () => {
    const toasts = ref<Toast[]>([]);
    let nextId = 1;

    function show(kind: ToastKind, message: string): void {
        const id = nextId++;
        toasts.value.push({ id, kind, message });
        setTimeout(() => dismiss(id), DURATION_MS[kind]);
    }

    function dismiss(id: number): void {
        toasts.value = toasts.value.filter((toast) => toast.id !== id);
    }

    return { toasts, show, dismiss };
});
