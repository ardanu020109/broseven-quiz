import { reactive } from 'vue';

const state = reactive({ items: [] });
let counter = 0;

function dismiss(id) {
    const index = state.items.findIndex((toast) => toast.id === id);

    if (index !== -1) {
        state.items.splice(index, 1);
    }
}

function push(type, message, timeout = 4000) {
    const id = ++counter;

    state.items.push({ id, type, message });

    if (timeout) {
        setTimeout(() => dismiss(id), timeout);
    }
}

export function useToast() {
    return {
        state,
        dismiss,
        success: (message) => push('success', message),
        error: (message) => push('error', message, 6500),
        info: (message) => push('info', message),
    };
}
