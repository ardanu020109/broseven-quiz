<script setup>
import BaseModal from './BaseModal.vue';

defineProps({
    modelValue: { type: Boolean, default: false },
    title: { type: String, default: 'Konfirmasi' },
    message: { type: String, default: '' },
    confirmText: { type: String, default: 'Ya, lanjutkan' },
    cancelText: { type: String, default: 'Batal' },
    danger: { type: Boolean, default: false },
    loading: { type: Boolean, default: false },
});

defineEmits(['update:modelValue', 'confirm']);
</script>

<template>
    <BaseModal
        :model-value="modelValue"
        :title="title"
        size="sm"
        :closable="!loading"
        @update:model-value="$emit('update:modelValue', $event)"
    >
        <p class="confirm__message">{{ message }}</p>

        <template #footer>
            <button type="button" class="btn btn--ghost btn--sm" :disabled="loading" @click="$emit('update:modelValue', false)">
                {{ cancelText }}
            </button>
            <button
                type="button"
                class="btn btn--sm"
                :class="danger ? 'btn--secondary' : 'btn--primary'"
                :disabled="loading"
                @click="$emit('confirm')"
            >
                <span v-if="loading" class="spinner spinner--sm"></span>
                {{ confirmText }}
            </button>
        </template>
    </BaseModal>
</template>
