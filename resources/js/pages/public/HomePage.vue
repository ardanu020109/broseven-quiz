<script setup>
import { ref } from 'vue';
import { ping } from '@/services/systemService';

const loading = ref(false);
const result = ref(null);
const errorMessage = ref('');

const palette = [
    { name: 'Primary Teal', hex: '#44AD9F' },
    { name: 'Secondary Red', hex: '#F73A38' },
    { name: 'Accent Lime', hex: '#E3FAA2' },
    { name: 'Dark Green', hex: '#174D0B' },
    { name: 'Dark Brown', hex: '#291000' },
    { name: 'Light BG', hex: '#F7FAF9' },
];

async function checkConnection() {
    loading.value = true;
    errorMessage.value = '';
    result.value = null;

    try {
        result.value = await ping();
    } catch (error) {
        errorMessage.value =
            error.response?.data?.message ?? error.message ?? 'Gagal terhubung ke server.';
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <main class="setup-check">
        <section class="setup-check__card">
            <span class="setup-check__badge">Fase 1 · Persiapan</span>

            <h1 class="setup-check__title">BroSeven! <span>Quiz</span></h1>

            <p class="text-muted">
                Laravel 13, Vue 3, dan Vite sudah terpasang. Klik tombol di bawah untuk memastikan
                frontend, backend, dan database saling terhubung.
            </p>

            <div class="setup-check__actions">
                <button
                    type="button"
                    class="btn btn--primary"
                    :disabled="loading"
                    @click="checkConnection"
                >
                    <i class="bi bi-activity"></i>
                    {{ loading ? 'Memeriksa...' : 'Tes koneksi server & database' }}
                </button>
            </div>

            <p v-if="errorMessage" class="setup-check__error" role="alert">
                {{ errorMessage }}
            </p>

            <ul v-if="result" class="setup-check__result">
                <li>
                    <span>Aplikasi</span>
                    <strong>{{ result.app }}</strong>
                </li>
                <li>
                    <span>Laravel</span>
                    <strong>{{ result.laravel }}</strong>
                </li>
                <li>
                    <span>PHP</span>
                    <strong>{{ result.php }}</strong>
                </li>
                <li>
                    <span>Database</span>
                    <strong :class="result.database ? 'is-ok' : 'is-fail'">
                        {{ result.database ? 'Terhubung' : 'Gagal terhubung' }}
                    </strong>
                </li>
            </ul>

            <div class="setup-check__palette">
                <div
                    v-for="color in palette"
                    :key="color.hex"
                    class="setup-check__swatch"
                    :style="{ '--swatch': color.hex }"
                >
                    <strong>{{ color.name }}</strong>
                    <span>{{ color.hex }}</span>
                </div>
            </div>
        </section>
    </main>
</template>
