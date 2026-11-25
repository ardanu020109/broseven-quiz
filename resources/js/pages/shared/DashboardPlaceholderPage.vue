<script setup>
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuth } from '@/composables/useAuth';
import { rolePing } from '@/services/systemService';

const router = useRouter();
const { user, logout } = useAuth();

const loading = ref(false);
const feedback = ref(null);

const initials = computed(() =>
    (user.value?.name ?? '?')
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((word) => word[0].toUpperCase())
        .join('')
);

const otherRole = computed(() => (user.value?.role === 'superadmin' ? 'teacher' : 'superadmin'));

async function runPing(role) {
    loading.value = true;
    feedback.value = null;

    try {
        const data = await rolePing(role);
        feedback.value = { type: 'success', text: `/api/${role}/ping → 200. ${data.message}` };
    } catch (error) {
        const status = error.response?.status ?? '?';
        const message = error.response?.data?.message ?? error.message;
        feedback.value = { type: 'danger', text: `/api/${role}/ping → ${status}. ${message}` };
    } finally {
        loading.value = false;
    }
}

async function handleLogout() {
    await logout();
    await router.push({ name: 'login' });
}
</script>

<template>
    <main class="dash-check">
        <section v-if="user" class="dash-check__card">
            <div class="dash-check__profile">
                <div class="dash-check__avatar">{{ initials }}</div>
                <div>
                    <h2>{{ user.name }}</h2>
                    <p class="text-muted">@{{ user.username }}</p>
                    <span class="dash-check__role">{{ user.role_label }}</span>
                </div>
            </div>

            <p class="text-muted">
                Ini halaman sementara Fase 2 untuk membuktikan login dan pembatasan role berjalan.
                Dashboard sebenarnya dibuat pada fase berikutnya.
            </p>

            <div class="dash-check__actions">
                <button type="button" class="btn btn--primary" :disabled="loading" @click="runPing(user.role)">
                    <i class="bi bi-shield-check"></i> Tes akses role saya
                </button>
                <button type="button" class="btn btn--ghost" :disabled="loading" @click="runPing(otherRole)">
                    <i class="bi bi-shield-x"></i> Tes akses role lain
                </button>
                <button type="button" class="btn btn--secondary" @click="handleLogout">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </button>
            </div>

            <p v-if="feedback" class="alert" :class="`alert--${feedback.type}`" role="status">
                {{ feedback.text }}
            </p>
        </section>
    </main>
</template>
