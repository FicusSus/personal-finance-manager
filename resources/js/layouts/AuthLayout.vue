<script setup lang="ts">
import BrandMark from '@/components/BrandMark.vue';

defineProps<{ title: string; subtitle: string }>();
</script>

<template>
    <main class="flex min-h-dvh flex-col items-center justify-center px-4 py-10">
        <div class="w-full max-w-sm">
            <BrandMark class="mb-10" />
            <h1 class="text-2xl font-semibold tracking-tight">{{ title }}</h1>
            <p class="mt-1.5 mb-7 text-sm text-muted">{{ subtitle }}</p>
            <slot />
        </div>
    </main>
</template>
