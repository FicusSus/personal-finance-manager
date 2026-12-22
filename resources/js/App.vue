<script setup lang="ts">
import QueryState from '@/components/ui/QueryState.vue';
import ToastList from '@/components/ui/ToastList.vue';
import { useAuthStore } from '@/stores/auth';
import { getCurrentInstance, onMounted, ref } from 'vue';
import { RouterView } from 'vue-router';
import { router } from './router';

const auth = useAuthStore();
const app = getCurrentInstance()!.appContext.app;

const ready = ref(false);
const loading = ref(false);
const error = ref<string | null>(null);

/** The router starts only after the session is known, so guards can rely on it. */
async function start(): Promise<void> {
    loading.value = true;
    error.value = null;

    try {
        await auth.restore();
        app.use(router);
        await router.isReady();
        ready.value = true;
    } catch (reason) {
        error.value = reason instanceof Error ? reason.message : 'The application could not start.';
    } finally {
        loading.value = false;
    }
}

onMounted(start);
</script>

<template>
    <RouterView v-if="ready" />
    <main v-else class="mx-auto max-w-5xl p-6">
        <QueryState :ready="false" :error="error" :loading="loading" @retry="start" />
    </main>
    <ToastList />
</template>
