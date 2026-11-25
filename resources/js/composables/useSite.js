import { reactive, toRefs } from 'vue';
import { getLanding } from '@/services/publicService';

// State bersama untuk konten landing page.
const state = reactive({
    data: null,
    loading: false,
    error: '',
});

export function useSite() {
    async function load(force = false) {
        if (state.data && !force) {
            return;
        }

        state.loading = true;
        state.error = '';

        try {
            state.data = await getLanding();
        } catch (error) {
            state.error = error.response?.data?.message ?? 'Konten halaman tidak dapat dimuat.';
        } finally {
            state.loading = false;
        }
    }

    return { ...toRefs(state), load };
}
