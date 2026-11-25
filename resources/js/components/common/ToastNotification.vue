<script setup>
import { useToast } from '@/composables/useToast';

const { state, dismiss } = useToast();

const icons = {
    success: 'bi-check-circle-fill',
    error: 'bi-exclamation-triangle-fill',
    info: 'bi-info-circle-fill',
};
</script>

<template>
    <Teleport to="body">
        <div class="toast-stack" aria-live="polite">
            <TransitionGroup name="toast">
                <div v-for="toast in state.items" :key="toast.id" class="toast" :class="`toast--${toast.type}`" role="status">
                    <i :class="['bi', icons[toast.type]]"></i>
                    <span class="toast__message">{{ toast.message }}</span>
                    <button type="button" class="toast__close" aria-label="Tutup notifikasi" @click="dismiss(toast.id)">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
            </TransitionGroup>
        </div>
    </Teleport>
</template>
