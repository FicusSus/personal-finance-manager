<script setup lang="ts">
import BaseButton from '@/components/ui/BaseButton.vue';
import FormField from '@/components/ui/FormField.vue';
import { useSubmit } from '@/composables/useSubmit';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { useAuthStore } from '@/stores/auth';
import { CURRENCIES } from '@/types';
import type { Registration } from '@/api';
import { reactive } from 'vue';
import { RouterLink, useRouter } from 'vue-router';

const auth = useAuthStore();
const router = useRouter();
const { processing, errors, submit } = useSubmit();

const form = reactive<Registration>({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    currency: 'USD',
});

async function register(): Promise<void> {
    if (await submit(() => auth.register(form))) {
        await router.replace({ name: 'dashboard' });
    }
}
</script>

<template>
    <AuthLayout title="Create your account" subtitle="A set of starter categories will be ready for you.">
        <form class="space-y-4" novalidate @submit.prevent="register">
            <FormField v-slot="{ control }" label="Name" :error="errors.name">
                <input v-model="form.name" v-bind="control" type="text" autocomplete="name" class="field" />
            </FormField>
            <FormField v-slot="{ control }" label="Email" :error="errors.email">
                <input
                    v-model="form.email"
                    v-bind="control"
                    type="email"
                    autocomplete="username"
                    class="field"
                />
            </FormField>
            <FormField
                v-slot="{ control }"
                label="Password"
                :error="errors.password"
                hint="At least 8 characters with letters and numbers."
            >
                <input
                    v-model="form.password"
                    v-bind="control"
                    type="password"
                    autocomplete="new-password"
                    class="field"
                />
            </FormField>
            <FormField v-slot="{ control }" label="Repeat password">
                <input
                    v-model="form.password_confirmation"
                    v-bind="control"
                    type="password"
                    autocomplete="new-password"
                    class="field"
                />
            </FormField>
            <FormField v-slot="{ control }" label="Currency" :error="errors.currency">
                <select v-model="form.currency" v-bind="control" class="field">
                    <option v-for="currency in CURRENCIES" :key="currency">{{ currency }}</option>
                </select>
            </FormField>
            <BaseButton type="submit" :loading="processing" class="w-full">Create account</BaseButton>
        </form>
        <p class="mt-6 text-sm text-muted">
            Already registered?
            <RouterLink :to="{ name: 'login' }" class="font-semibold text-brand hover:underline"
                >Log in</RouterLink
            >
        </p>
    </AuthLayout>
</template>
