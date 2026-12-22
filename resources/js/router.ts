import { useAuthStore } from '@/stores/auth';
import { useLedgerStore } from '@/stores/ledger';
import { createRouter, createWebHistory } from 'vue-router';

declare module 'vue-router' {
    interface RouteMeta {
        title: string;
        /** Pages for visitors only, such as the login form. */
        guest?: boolean;
    }
}

export const router = createRouter({
    history: createWebHistory(),
    scrollBehavior: (to, from, savedPosition) =>
        savedPosition ?? (to.path === from.path ? undefined : { top: 0 }),
    routes: [
        {
            path: '/login',
            name: 'login',
            component: () => import('@/pages/LoginPage.vue'),
            meta: { title: 'Log in', guest: true },
        },
        {
            path: '/register',
            name: 'register',
            component: () => import('@/pages/RegisterPage.vue'),
            meta: { title: 'Create account', guest: true },
        },
        {
            path: '/',
            component: () => import('@/layouts/AppLayout.vue'),
            meta: { title: 'Dashboard' },
            children: [
                {
                    path: '',
                    name: 'dashboard',
                    component: () => import('@/pages/DashboardPage.vue'),
                    meta: { title: 'Dashboard' },
                },
                {
                    path: 'transactions',
                    name: 'transactions',
                    component: () => import('@/pages/TransactionsPage.vue'),
                    meta: { title: 'Transactions' },
                },
                {
                    path: 'budgets',
                    name: 'budgets',
                    component: () => import('@/pages/BudgetsPage.vue'),
                    meta: { title: 'Budgets' },
                },
                {
                    path: 'reports',
                    name: 'reports',
                    component: () => import('@/pages/ReportsPage.vue'),
                    meta: { title: 'Reports' },
                },
                {
                    path: 'categories',
                    name: 'categories',
                    component: () => import('@/pages/CategoriesPage.vue'),
                    meta: { title: 'Categories' },
                },
                {
                    path: 'settings',
                    name: 'settings',
                    component: () => import('@/pages/SettingsPage.vue'),
                    meta: { title: 'Settings' },
                },
                {
                    path: ':path(.*)*',
                    name: 'not-found',
                    component: () => import('@/pages/NotFoundPage.vue'),
                    meta: { title: 'Page not found' },
                },
            ],
        },
    ],
});

router.beforeEach(async (to) => {
    const auth = useAuthStore();

    if (to.meta.guest) {
        return auth.isAuthenticated ? { name: 'dashboard' } : true;
    }

    if (!auth.isAuthenticated) {
        return { name: 'login', query: to.fullPath === '/' ? {} : { redirect: to.fullPath } };
    }

    // Every signed-in screen relies on the categories, so they are loaded before the first one.
    const ledger = useLedgerStore();

    if (!ledger.categoriesLoaded) {
        await ledger.loadCategories();
    }

    return true;
});

router.afterEach((to) => {
    document.title = `${to.meta.title} · Finance Manager`;
});
