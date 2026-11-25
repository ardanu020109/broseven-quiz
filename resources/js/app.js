import 'bootstrap-icons/font/bootstrap-icons.css';
import { createApp } from 'vue';
import App from './App.vue';
import router from './router';
import reveal from './directives/reveal';
import { useAuth } from './composables/useAuth';

// Sesi berakhir atau akun dinonaktifkan: kembalikan ke halaman login.
window.addEventListener('auth:expired', () => {
    const auth = useAuth();
    auth.clear();

    if (router.currentRoute.value.name !== 'login') {
        router.push({ name: 'login' });
    }
});

createApp(App).use(router).directive('reveal', reveal).mount('#app');
