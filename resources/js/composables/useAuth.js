import { computed, reactive } from 'vue';
import * as authService from '@/services/authService';

// State bersama (singleton) untuk seluruh aplikasi.
const state = reactive({
    user: null,
    initialized: false,
});

// Hapus jejak lokal (jawaban ujian yang belum terkirim) agar tidak tertinggal di perangkat bersama.
function clearLocalTraces() {
    try {
        Object.keys(window.localStorage)
            .filter((key) => key.startsWith('exam_pending_'))
            .forEach((key) => window.localStorage.removeItem(key));
    } catch {
        // penyimpanan tidak tersedia: abaikan
    }
}

export function useAuth() {
    const user = computed(() => state.user);
    const isAuthenticated = computed(() => state.user !== null);
    const role = computed(() => state.user?.role ?? null);

    // Cek sesi ke server sekali saat aplikasi dibuka.
    async function init() {
        if (state.initialized) {
            return;
        }

        try {
            state.user = await authService.me();
        } catch {
            state.user = null;
        } finally {
            state.initialized = true;
        }
    }

    async function login(credentials) {
        state.user = await authService.login(credentials);
        return state.user;
    }

    async function logout() {
        try {
            await authService.logout();
        } finally {
            state.user = null;
            clearLocalTraces();
        }
    }

    // Perbarui data user setelah profil/foto diubah.
    function setUser(updated) {
        state.user = updated;
    }

    function clear() {
        state.user = null;
        clearLocalTraces();
    }

    return { user, isAuthenticated, role, init, login, logout, setUser, clear };
}
