<script setup lang="ts">
defineProps<{ label: string; value: string; note?: string; markClass?: string }>();
</script>

<template>
    <div class="min-w-0 rounded-2xl border border-line bg-surface p-4 sm:p-5">
        <p class="flex items-center gap-2 text-sm text-muted">
            <span v-if="markClass" class="size-2.5 rounded-sm" :class="markClass" aria-hidden="true" />
            {{ label }}
        </p>
        <p class="mt-1.5 text-xl font-semibold tracking-tight break-words sm:text-2xl">{{ value }}</p>
        <p v-if="note" class="mt-1 text-sm text-muted">{{ note }}</p>
    </div>
</template>
