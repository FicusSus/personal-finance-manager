import { onUnauthorized } from '@/api/client';
import App from '@/App.vue';
import { router } from '@/router';
import { useAuthStore } from '@/stores/auth';
import { useLedgerStore } from '@/stores/ledger';
import { useToastStore } from '@/stores/toasts';
import { createPinia } from 'pinia';
import { createApp } from 'vue';

const app = createApp(App).use(createPinia());

onUnauthorized(() => {
    const auth = useAuthStore();

    // The first request of a visitor is also unauthorized; only an ended session needs action.
    if (!auth.isAuthenticated) {
        return;
    }

    auth.clear();
    useLedgerStore().clear();
    useToastStore().show('warning', 'Your session has ended. Please log in again.');
    void router.push({ name: 'login', query: { redirect: router.currentRoute.value.fullPath } });
});

router.onError((error) => {
    useToastStore().show('error', error instanceof Error ? error.message : 'The page could not be opened.');
});

app.mount('#app');
