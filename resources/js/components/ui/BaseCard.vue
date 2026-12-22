<script setup lang="ts">
defineProps<{ title?: string }>();
</script>

<template>
    <section class="min-w-0 rounded-2xl border border-line bg-surface p-4 sm:p-5">
        <header v-if="title" class="mb-4 flex min-h-8 items-center justify-between gap-3">
            <h2 class="font-semibold">{{ title }}</h2>
            <slot name="action" />
        </header>
        <slot />
    </section>
</template>
