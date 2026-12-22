<script setup lang="ts">
import { authApi, type Profile } from '@/api';
import BaseButton from '@/components/ui/BaseButton.vue';
import BaseCard from '@/components/ui/BaseCard.vue';
import FormField from '@/components/ui/FormField.vue';
import PageHeader from '@/components/ui/PageHeader.vue';
import { useSubmit } from '@/composables/useSubmit';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toasts';
import { CURRENCIES } from '@/types';
import { reactive } from 'vue';

const auth = useAuthStore();
const toasts = useToastStore();

const profile = reactive<Profile>({
    name: auth.user?.name ?? '',
    email: auth.user?.email ?? '',
    currency: auth.currency,
});
const { processing: savingProfile, errors: profileErrors, submit: submitProfile } = useSubmit();

const EMPTY_PASSWORDS = { current_password: '', password: '', password_confirmation: '' };
const passwords = reactive({ ...EMPTY_PASSWORDS });
const { processing: savingPassword, errors: passwordErrors, submit: submitPassword } = useSubmit();

async function saveProfile(): Promise<void> {
    if (await submitProfile(() => auth.updateProfile(profile))) {
        toasts.show('success', 'Profile updated.');
    }
}

async function savePassword(): Promise<void> {
    if (await submitPassword(() => authApi.updatePassword(passwords))) {
        Object.assign(passwords, EMPTY_PASSWORDS);
        toasts.show('success', 'Password changed. Other devices have been logged out.');
    }
}
</script>

<template>
    <PageHeader title="Settings" />
    <div class="grid items-start gap-4 lg:grid-cols-2">
        <BaseCard title="Profile">
            <form class="space-y-4" novalidate @submit.prevent="saveProfile">
                <FormField v-slot="{ control }" label="Name" :error="profileErrors.name">
                    <input
                        v-model="profile.name"
                        v-bind="control"
                        type="text"
                        autocomplete="name"
                        class="field"
                    />
                </FormField>
                <FormField v-slot="{ control }" label="Email" :error="profileErrors.email">
                    <input
                        v-model="profile.email"
                        v-bind="control"
                        type="email"
                        autocomplete="email"
                        class="field"
                    />
                </FormField>
                <FormField
                    v-slot="{ control }"
                    label="Currency"
                    :error="profileErrors.currency"
                    hint="Changes how amounts are displayed. They are not converted."
                >
                    <select v-model="profile.currency" v-bind="control" class="field">
                        <option v-for="currency in CURRENCIES" :key="currency">{{ currency }}</option>
                    </select>
                </FormField>
                <BaseButton type="submit" :loading="savingProfile">Save profile</BaseButton>
            </form>
        </BaseCard>
        <BaseCard title="Password">
            <form class="space-y-4" novalidate @submit.prevent="savePassword">
                <FormField
                    v-slot="{ control }"
                    label="Current password"
                    :error="passwordErrors.current_password"
                >
                    <input
                        v-model="passwords.current_password"
                        v-bind="control"
                        type="password"
                        autocomplete="current-password"
                        class="field"
                    />
                </FormField>
                <FormField
                    v-slot="{ control }"
                    label="New password"
                    :error="passwordErrors.password"
                    hint="At least 8 characters with letters and numbers."
                >
                    <input
                        v-model="passwords.password"
                        v-bind="control"
                        type="password"
                        autocomplete="new-password"
                        class="field"
                    />
                </FormField>
                <FormField v-slot="{ control }" label="Repeat new password">
                    <input
                        v-model="passwords.password_confirmation"
                        v-bind="control"
                        type="password"
                        autocomplete="new-password"
                        class="field"
                    />
                </FormField>
                <BaseButton type="submit" :loading="savingPassword">Change password</BaseButton>
            </form>
        </BaseCard>
    </div>
</template>
