import { authApi, type Credentials, type Profile, type Registration } from '@/api';
import { ApiError } from '@/api/client';
import type { Currency, User } from '@/types';
import { defineStore } from 'pinia';
import { computed, ref } from 'vue';

export const useAuthStore = defineStore('auth', () => {
    const user = ref<User | null>(null);
    const isAuthenticated = computed(() => user.value !== null);
    const currency = computed<Currency>(() => user.value?.currency ?? 'USD');

    /** Restores the session after a page load. */
    async function restore(): Promise<void> {
        try {
            user.value = await authApi.user();
        } catch (error) {
            if (!(error instanceof ApiError && error.status === 401)) {
                throw error;
            }
        }
    }

    async function login(credentials: Credentials): Promise<void> {
        user.value = await authApi.login(credentials);
    }

    async function register(registration: Registration): Promise<void> {
        user.value = await authApi.register(registration);
    }

    async function updateProfile(profile: Profile): Promise<void> {
        user.value = await authApi.updateProfile(profile);
    }

    async function logout(): Promise<void> {
        await authApi.logout();
        clear();
    }

    function clear(): void {
        user.value = null;
    }

    return { user, isAuthenticated, currency, restore, login, register, updateProfile, logout, clear };
});
