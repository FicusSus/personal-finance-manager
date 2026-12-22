<script setup lang="ts">
import EmptyState from '@/components/ui/EmptyState.vue';
import { Compass } from '@lucide/vue';
import { RouterLink } from 'vue-router';
</script>

<template>
    <EmptyState
        :icon="Compass"
        title="Page not found"
        description="The address may be mistyped or out of date."
    >
        <RouterLink :to="{ name: 'dashboard' }" class="font-semibold text-brand hover:underline">
            Go to the dashboard
        </RouterLink>
    </EmptyState>
</template>
