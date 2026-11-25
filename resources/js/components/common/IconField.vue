<script setup>
import { iconSuggestions } from '@/utils/iconSuggestions';

defineProps({
    modelValue: { type: String, default: '' },
    id: { type: String, required: true },
    label: { type: String, default: 'Ikon' },
    error: { type: String, default: '' },
});

defineEmits(['update:modelValue']);
</script>

<template>
    <div class="form-field">
        <label class="form-label" :for="id">{{ label }}</label>

        <div class="icon-field">
            <span class="icon-field__preview">
                <i :class="['bi', `bi-${modelValue || 'question-circle'}`]"></i>
            </span>
            <input
                :id="id"
                class="form-control"
                :class="{ 'form-control--error': error }"
                :value="modelValue"
                :list="`${id}-list`"
                maxlength="50"
                placeholder="contoh: trophy"
                @input="$emit('update:modelValue', $event.target.value.trim().toLowerCase())"
            />
            <datalist :id="`${id}-list`">
                <option v-for="name in iconSuggestions" :key="name" :value="name"></option>
            </datalist>
        </div>

        <p v-if="error" class="form-error">{{ error }}</p>
        <p v-else class="form-hint">
            Nama ikon dari
            <a href="https://icons.getbootstrap.com" target="_blank" rel="noopener noreferrer">Bootstrap Icons</a>
            (tanpa awalan "bi-").
        </p>
    </div>
</template>
