<script setup lang="ts">
import BaseButton from '@/components/ui/BaseButton.vue';
import FormField from '@/components/ui/FormField.vue';
import { useSubmit } from '@/composables/useSubmit';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { useAuthStore } from '@/stores/auth';
import { reactive } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';

const auth = useAuthStore();
const route = useRoute();
const router = useRouter();
const { processing, errors, submit } = useSubmit();

const form = reactive({ email: '', password: '', remember: false });

async function login(): Promise<void> {
    if (await submit(() => auth.login(form))) {
        const { redirect } = route.query;
        await router.replace(typeof redirect === 'string' ? redirect : { name: 'dashboard' });
    } else {
        form.password = '';
    }
}
</script>

<template>
    <AuthLayout title="Welcome back" subtitle="Log in to see where your money goes.">
        <form class="space-y-4" novalidate @submit.prevent="login">
            <FormField v-slot="{ control }" label="Email" :error="errors.email">
                <input
                    v-model="form.email"
                    v-bind="control"
                    type="email"
                    autocomplete="username"
                    class="field"
                />
            </FormField>
            <FormField v-slot="{ control }" label="Password" :error="errors.password">
                <input
                    v-model="form.password"
                    v-bind="control"
                    type="password"
                    autocomplete="current-password"
                    class="field"
                />
            </FormField>
            <label class="flex items-center gap-2 text-sm">
                <input v-model="form.remember" type="checkbox" class="size-4 accent-brand" />
                Keep me logged in
            </label>
            <BaseButton type="submit" :loading="processing" class="w-full">Log in</BaseButton>
        </form>
        <p class="mt-6 text-sm text-muted">
            No account yet?
            <RouterLink :to="{ name: 'register' }" class="font-semibold text-brand hover:underline">
                Create one
            </RouterLink>
        </p>
    </AuthLayout>
</template>
