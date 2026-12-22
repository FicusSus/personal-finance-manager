<script setup lang="ts">
import type { Category } from '@/types';
import { categoryIcon } from '@/utils/categories';

defineProps<{ category: Pick<Category, 'color' | 'icon'> | null }>();
</script>

<template>
    <span
        class="relative inline-flex size-9 shrink-0 items-center justify-center rounded-lg text-other"
        :style="category ? { color: category.color } : undefined"
    >
        <span class="absolute inset-0 rounded-lg bg-current opacity-15" aria-hidden="true" />
        <component :is="categoryIcon(category?.icon)" class="relative size-4.5" aria-hidden="true" />
    </span>
</template>
