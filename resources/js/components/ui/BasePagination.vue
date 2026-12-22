<script setup lang="ts">
import type { PageMeta } from '@/types';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import IconButton from './IconButton.vue';

defineProps<{ meta: PageMeta }>();

const emit = defineEmits<{ change: [page: number] }>();
</script>

<template>
    <nav v-if="meta.last_page > 1" aria-label="Pagination" class="flex items-center justify-between gap-3">
        <p class="text-sm text-muted">Page {{ meta.current_page }} of {{ meta.last_page }}</p>
        <div class="flex gap-1">
            <IconButton
                :icon="ChevronLeft"
                label="Previous page"
                :disabled="meta.current_page <= 1"
                @click="emit('change', meta.current_page - 1)"
            />
            <IconButton
                :icon="ChevronRight"
                label="Next page"
                :disabled="meta.current_page >= meta.last_page"
                @click="emit('change', meta.current_page + 1)"
            />
        </div>
    </nav>
</template>
