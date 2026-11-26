<script setup>
import { onBeforeUnmount, ref, watch } from 'vue';

const props = defineProps({
    modelValue: { type: String, default: '' },
    placeholder: { type: String, default: 'Cari...' },
    delay: { type: Number, default: 400 },
});

const emit = defineEmits(['update:modelValue']);

const local = ref(props.modelValue);
let timer = null;

watch(
    () => props.modelValue,
    (value) => {
        if (value !== local.value) {
            local.value = value;
        }
    }
);

watch(local, (value) => {
    clearTimeout(timer);
    timer = setTimeout(() => emit('update:modelValue', value), props.delay);
});

onBeforeUnmount(() => clearTimeout(timer));
</script>

<template>
    <div class="search-input">
        <i class="bi bi-search"></i>
        <input v-model="local" type="search" class="form-control" :placeholder="placeholder" :aria-label="placeholder" />
        <button v-if="local" type="button" class="icon-btn search-input__clear" aria-label="Hapus pencarian" @click="local = ''">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
</template>
