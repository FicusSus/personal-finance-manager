<script setup lang="ts">
import { categoriesApi } from '@/api';
import { useSubmit } from '@/composables/useSubmit';
import { useLedgerStore } from '@/stores/ledger';
import { useToastStore } from '@/stores/toasts';
import type { Category, TransactionType } from '@/types';
import { CATEGORY_COLORS, CATEGORY_ICONS } from '@/utils/categories';
import { Check } from '@lucide/vue';
import { reactive } from 'vue';
import CategoryIcon from './CategoryIcon.vue';
import BaseButton from './ui/BaseButton.vue';
import BaseModal from './ui/BaseModal.vue';
import FormField from './ui/FormField.vue';

const { category, type } = defineProps<{ type: TransactionType; category?: Category }>();

const emit = defineEmits<{ close: [] }>();

const ledger = useLedgerStore();
const toasts = useToastStore();
const { processing, errors, submit } = useSubmit();

const form = reactive({
    name: category?.name ?? '',
    color: category?.color ?? CATEGORY_COLORS[0]!,
    icon: category?.icon ?? 'tag',
});

async function save(): Promise<void> {
    const succeeded = await submit(async () => {
        await (category ? categoriesApi.update(category.id, form) : categoriesApi.create({ ...form, type }));
        await ledger.loadCategories();
    });

    if (succeeded) {
        toasts.show('success', category ? 'Category updated.' : 'Category added.');
        ledger.markChanged();
        emit('close');
    }
}
</script>

<template>
    <BaseModal :title="category ? 'Edit category' : `New ${type} category`" @close="emit('close')">
        <form class="space-y-5" novalidate @submit.prevent="save">
            <div class="flex items-end gap-3">
                <FormField v-slot="{ control }" label="Name" :error="errors.name" class="flex-1">
                    <input
                        v-model="form.name"
                        v-bind="control"
                        type="text"
                        maxlength="60"
                        class="field"
                        autofocus
                    />
                </FormField>
                <CategoryIcon v-if="!errors.name" :category="form" class="mb-0.5" />
            </div>
            <fieldset>
                <legend class="mb-2 text-sm font-medium">Color</legend>
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        v-for="color in CATEGORY_COLORS"
                        :key="color"
                        type="button"
                        :aria-label="`Color ${color}`"
                        :aria-pressed="form.color === color"
                        :style="{ backgroundColor: color }"
                        class="flex size-9 items-center justify-center rounded-full text-white"
                        @click="form.color = color"
                    >
                        <Check v-if="form.color === color" class="size-4.5" aria-hidden="true" />
                    </button>
                    <label class="flex min-h-9 items-center gap-2 pl-1 text-sm text-muted">
                        <input
                            v-model="form.color"
                            type="color"
                            class="size-9 cursor-pointer rounded-lg border border-line bg-surface p-1"
                        />
                        Custom
                    </label>
                </div>
                <p v-if="errors.color" class="mt-1.5 text-sm text-danger" role="alert">{{ errors.color }}</p>
            </fieldset>
            <fieldset>
                <legend class="mb-2 text-sm font-medium">Icon</legend>
                <div class="grid grid-cols-6 gap-1.5 sm:grid-cols-8">
                    <button
                        v-for="(icon, name) in CATEGORY_ICONS"
                        :key="name"
                        type="button"
                        :aria-label="String(name).replace('-', ' ')"
                        :aria-pressed="form.icon === name"
                        class="flex h-10 items-center justify-center rounded-lg border transition-colors"
                        :class="
                            form.icon === name
                                ? 'border-brand bg-sunken text-ink'
                                : 'border-transparent text-muted hover:bg-sunken'
                        "
                        @click="form.icon = String(name)"
                    >
                        <component :is="icon" class="size-5" aria-hidden="true" />
                    </button>
                </div>
                <p v-if="errors.icon" class="mt-1.5 text-sm text-danger" role="alert">{{ errors.icon }}</p>
            </fieldset>
            <div class="flex justify-end gap-2">
                <BaseButton variant="secondary" @click="emit('close')">Cancel</BaseButton>
                <BaseButton type="submit" :loading="processing">
                    {{ category ? 'Save changes' : 'Add category' }}
                </BaseButton>
            </div>
        </form>
    </BaseModal>
</template>
