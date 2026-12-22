<script setup lang="ts">
import BrandMark from '@/components/BrandMark.vue';
import TransactionForm from '@/components/TransactionForm.vue';
import BaseButton from '@/components/ui/BaseButton.vue';
import IconButton from '@/components/ui/IconButton.vue';
import { useSubmit } from '@/composables/useSubmit';
import { useTheme } from '@/composables/useTheme';
import { useAuthStore } from '@/stores/auth';
import { useLedgerStore } from '@/stores/ledger';
import {
    ArrowLeftRight,
    ChartColumn,
    LayoutDashboard,
    LogOut,
    Moon,
    Plus,
    Settings,
    Sun,
    Tags,
    Target,
} from '@lucide/vue';
import { ref } from 'vue';
import { RouterLink, RouterView, useRouter } from 'vue-router';

const auth = useAuthStore();
const ledger = useLedgerStore();
const router = useRouter();
const { isDark, toggle: toggleTheme } = useTheme();
const { submit } = useSubmit();

const NAVIGATION = [
    { name: 'dashboard', label: 'Dashboard', icon: LayoutDashboard },
    { name: 'transactions', label: 'Transactions', icon: ArrowLeftRight },
    { name: 'budgets', label: 'Budgets', icon: Target },
    { name: 'reports', label: 'Reports', icon: ChartColumn },
    { name: 'categories', label: 'Categories', icon: Tags },
];

const addingTransaction = ref(false);

async function logout(): Promise<void> {
    if (await submit(auth.logout)) {
        ledger.clear();
        await router.push({ name: 'login' });
    }
}
</script>

<template>
    <div class="min-h-dvh lg:pl-60">
        <aside class="fixed inset-y-0 left-0 hidden w-60 flex-col bg-forest px-3 py-5 text-white lg:flex">
            <BrandMark class="px-2" />
            <nav aria-label="Main" class="mt-8 flex flex-1 flex-col gap-1">
                <RouterLink
                    v-for="item in NAVIGATION"
                    :key="item.name"
                    :to="{ name: item.name }"
                    class="flex min-h-10 items-center gap-3 rounded-lg px-3 text-sm font-medium text-white/75 transition-colors hover:bg-white/10 hover:text-white"
                    exact-active-class="bg-white/12 text-white!"
                >
                    <component :is="item.icon" class="size-4.5" aria-hidden="true" />
                    {{ item.label }}
                </RouterLink>
            </nav>
            <p class="truncate px-3 text-sm text-white/75">{{ auth.user?.name }}</p>
        </aside>

        <header
            class="sticky top-0 z-10 flex h-16 items-center justify-between gap-2 border-b border-line bg-canvas/90 px-4 backdrop-blur sm:px-6 lg:justify-end"
        >
            <BrandMark class="lg:hidden" />
            <div class="flex items-center gap-1">
                <IconButton
                    :icon="isDark ? Sun : Moon"
                    :label="isDark ? 'Use light theme' : 'Use dark theme'"
                    @click="toggleTheme"
                />
                <RouterLink v-slot="{ navigate }" :to="{ name: 'settings' }" custom>
                    <IconButton :icon="Settings" label="Settings" @click="navigate" />
                </RouterLink>
                <IconButton :icon="LogOut" label="Log out" @click="logout" />
                <div class="ml-2 hidden sm:block">
                    <BaseButton @click="addingTransaction = true">
                        <Plus class="size-4" aria-hidden="true" />
                        Add transaction
                    </BaseButton>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-4 pt-6 pb-40 sm:px-6 lg:pb-10">
            <RouterView />
        </main>

        <button
            type="button"
            aria-label="Add transaction"
            class="fixed right-4 bottom-24 z-10 flex size-14 items-center justify-center rounded-2xl bg-brand text-on-brand shadow-lg sm:hidden"
            @click="addingTransaction = true"
        >
            <Plus class="size-6" aria-hidden="true" />
        </button>

        <nav
            aria-label="Main"
            class="fixed inset-x-0 bottom-0 z-10 grid grid-cols-5 border-t border-line bg-surface pb-[env(safe-area-inset-bottom)] lg:hidden"
        >
            <RouterLink
                v-for="item in NAVIGATION"
                :key="item.name"
                :to="{ name: item.name }"
                class="flex min-h-16 flex-col items-center justify-center gap-1 text-[0.6875rem] font-medium text-muted"
                exact-active-class="text-brand!"
            >
                <component :is="item.icon" class="size-5" aria-hidden="true" />
                {{ item.label }}
            </RouterLink>
        </nav>

        <TransactionForm v-if="addingTransaction" @close="addingTransaction = false" />
    </div>
</template>
