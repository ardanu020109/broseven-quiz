import 'bootstrap-icons/font/bootstrap-icons.css';
import { createApp } from 'vue';
import App from './App.vue';
import router from './router';
import reveal from './directives/reveal';
import { useAuth } from './composables/useAuth';
import { useToast } from './composables/useToast';

const toast = useToast();
let lastNotice = 0;

// Galat tak terduga (bug): catat di console dan beri tahu pengguna (maksimal 1 kali per 5 detik).
function notifyUnexpected(error) {
    console.error(error);

    const now = Date.now();

    if (now - lastNotice < 5000) {
        return;
    }

    lastNotice = now;
    toast.error('Terjadi kesalahan tak terduga. Muat ulang halaman jika masalah berlanjut.');
}

// Sesi berakhir atau akun dinonaktifkan: kembalikan ke halaman login.
window.addEventListener('auth:expired', () => {
    const auth = useAuth();
    auth.clear();

    if (router.currentRoute.value.name !== 'login') {
        router.push({ name: 'login' });
    }
});

window.addEventListener('unhandledrejection', (event) => notifyUnexpected(event.reason));

const app = createApp(App);

app.config.errorHandler = (error) => notifyUnexpected(error);

app.use(router).directive('reveal', reveal).mount('#app');
