<script setup>
import { computed } from 'vue';

const props = defineProps({
    modelValue: { type: String, default: '' },
    label: { type: String, required: true },
    id: { type: String, required: true },
    hint: { type: String, default: '' },
    error: { type: String, default: '' },
    defaultValue: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);

const HEX = /^#[0-9a-fA-F]{6}$/;

const valid = computed(() => HEX.test(props.modelValue));
const pickerValue = computed(() => (valid.value ? props.modelValue.toLowerCase() : '#000000'));
const canReset = computed(
    () => props.defaultValue && props.modelValue.toUpperCase() !== props.defaultValue.toUpperCase()
);

function onPick(event) {
    emit('update:modelValue', event.target.value.toUpperCase());
}

function onText(event) {
    emit('update:modelValue', event.target.value.trim());
}
</script>

<template>
    <div class="form-field">
        <label class="form-label" :for="id">{{ label }}</label>

        <div class="color-field">
            <input
                type="color"
                class="color-field__picker"
                :value="pickerValue"
                :aria-label="`Pilih warna ${label}`"
                @input="onPick"
            />
            <input
                :id="id"
                type="text"
                class="form-control color-field__text"
                :class="{ 'form-control--error': !valid || error }"
                :value="modelValue"
                maxlength="7"
                spellcheck="false"
                placeholder="#RRGGBB"
                @input="onText"
            />
            <button
                v-if="canReset"
                type="button"
                class="icon-btn"
                title="Pulihkan warna default"
                aria-label="Pulihkan warna default"
                @click="emit('update:modelValue', defaultValue)"
            >
                <i class="bi bi-arrow-counterclockwise"></i>
            </button>
        </div>

        <p v-if="!valid" class="form-error">Gunakan format #RRGGBB.</p>
        <p v-else-if="error" class="form-error">{{ error }}</p>
        <p v-else-if="hint" class="form-hint">{{ hint }}</p>
    </div>
</template>
