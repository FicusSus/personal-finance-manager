<script setup lang="ts">
import BaseButton from './BaseButton.vue';
import BaseModal from './BaseModal.vue';

defineProps<{ title: string; confirmLabel: string; processing: boolean }>();

const emit = defineEmits<{ confirm: []; close: [] }>();
</script>

<template>
    <BaseModal :title="title" @close="emit('close')">
        <p class="text-sm leading-relaxed text-muted"><slot /></p>
        <div class="mt-6 flex justify-end gap-2">
            <BaseButton variant="secondary" @click="emit('close')">Cancel</BaseButton>
            <BaseButton variant="danger" :loading="processing" @click="emit('confirm')">{{
                confirmLabel
            }}</BaseButton>
        </div>
    </BaseModal>
</template>
