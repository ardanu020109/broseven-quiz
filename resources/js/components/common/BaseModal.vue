<script setup>
import { onBeforeUnmount, watch } from 'vue';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    title: { type: String, default: '' },
    size: { type: String, default: 'md' },
    closable: { type: Boolean, default: true },
});

const emit = defineEmits(['update:modelValue']);

function close() {
    if (props.closable) {
        emit('update:modelValue', false);
    }
}

function onKeydown(event) {
    if (event.key === 'Escape') {
        close();
    }
}

watch(
    () => props.modelValue,
    (open) => {
        document.body.style.overflow = open ? 'hidden' : '';

        if (open) {
            document.addEventListener('keydown', onKeydown);
        } else {
            document.removeEventListener('keydown', onKeydown);
        }
    },
    { immediate: true }
);

onBeforeUnmount(() => {
    document.body.style.overflow = '';
    document.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <Teleport to="body">
        <Transition name="modal">
            <div v-if="modelValue" class="modal" @mousedown.self="close">
                <div class="modal__dialog" :class="`modal__dialog--${size}`" role="dialog" aria-modal="true" :aria-label="title">
                    <header class="modal__header">
                        <h3>{{ title }}</h3>
                        <button type="button" class="icon-btn" aria-label="Tutup" :disabled="!closable" @click="close">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </header>
                    <div class="modal__body">
                        <slot />
                    </div>
                    <footer v-if="$slots.footer" class="modal__footer">
                        <slot name="footer" />
                    </footer>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
