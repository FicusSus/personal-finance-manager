import { ApiError } from '@/api/client';
import { useToastStore } from '@/stores/toasts';
import { ref } from 'vue';

/** Runs a form request and keeps its progress and the validation messages of the server. */
export function useSubmit() {
    const toasts = useToastStore();
    const processing = ref(false);
    const errors = ref<Record<string, string>>({});

    /** Returns true when the action succeeded. */
    async function submit(action: () => Promise<unknown>): Promise<boolean> {
        if (processing.value) {
            return false;
        }

        processing.value = true;
        errors.value = {};

        try {
            await action();

            return true;
        } catch (error) {
            if (error instanceof ApiError && Object.keys(error.errors).length > 0) {
                errors.value = Object.fromEntries(
                    Object.entries(error.errors).map(([field, messages]) => [field, messages[0] ?? '']),
                );
            } else {
                toasts.show('error', error instanceof Error ? error.message : 'Something went wrong.');
            }

            return false;
        } finally {
            processing.value = false;
        }
    }

    return { processing, errors, submit };
}
