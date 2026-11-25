<script setup>
import { onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuth } from '@/composables/useAuth';
import { useSite } from '@/composables/useSite';

const router = useRouter();
const { login } = useAuth();
const { data: siteData, load: loadSite } = useSite();

onMounted(() => loadSite());

const form = reactive({
    login: '',
    password: '',
    remember: false,
});

const errors = ref({});
const generalError = ref('');
const loading = ref(false);
const showPassword = ref(false);

function validate() {
    const found = {};

    if (!form.login.trim()) {
        found.login = ['Username atau email wajib diisi.'];
    }

    if (!form.password) {
        found.password = ['Password wajib diisi.'];
    }

    errors.value = found;

    return Object.keys(found).length === 0;
}

async function submit() {
    generalError.value = '';

    if (!validate()) {
        return;
    }

    loading.value = true;

    try {
        const user = await login({
            login: form.login.trim(),
            password: form.password,
            remember: form.remember,
        });

        await router.push(user.dashboard_path);
    } catch (error) {
        const status = error.response?.status;

        if (status === 422 || status === 429) {
            errors.value = error.response.data.errors ?? {};
        } else {
            generalError.value =
                error.response?.data?.message ?? 'Terjadi kesalahan. Silakan coba lagi.';
        }
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <main class="auth">
        <section class="auth__brand">
            <div class="auth__logo">
                <img v-if="siteData?.site.logo_url" :src="siteData.site.logo_url" :alt="siteData.site.name" class="auth__logo-img" />
                <span v-else class="auth__logo-mark"><i class="bi bi-mortarboard-fill"></i></span>
                <span v-if="!siteData?.site.logo_url">{{ siteData?.site.name ?? 'BroSeven! Quiz' }}</span>
            </div>

            <div class="auth__tagline">
                <h2>Belajar dan ujian online jadi lebih mudah.</h2>
                <p>
                    Platform ujian digital untuk teacher dan student dengan penilaian otomatis,
                    ranking, dan laporan hasil yang jelas.
                </p>
            </div>

            <ul class="auth__features">
                <li><i class="bi bi-ui-checks"></i> Soal pilihan ganda dan essay</li>
                <li><i class="bi bi-stopwatch"></i> Timer ujian yang divalidasi server</li>
                <li><i class="bi bi-trophy"></i> Ranking dan statistik nilai</li>
            </ul>
        </section>

        <section class="auth__panel">
            <div class="auth__form-wrap">
                <div>
                    <h1>Masuk</h1>
                    <p class="text-muted">Gunakan akun yang diberikan oleh administrator atau teacher Anda.</p>
                </div>

                <p v-if="generalError" class="alert alert--danger" role="alert">{{ generalError }}</p>

                <form class="auth__form" novalidate @submit.prevent="submit">
                    <div class="form-field">
                        <label class="form-label" for="login">Username atau email</label>
                        <div class="input-group">
                            <i class="bi bi-person"></i>
                            <input
                                id="login"
                                v-model="form.login"
                                class="form-control"
                                :class="{ 'form-control--error': errors.login }"
                                type="text"
                                autocomplete="username"
                                placeholder="Masukkan username atau email"
                                autofocus
                            />
                        </div>
                        <p v-if="errors.login" class="form-error">{{ errors.login[0] }}</p>
                    </div>

                    <div class="form-field">
                        <label class="form-label" for="password">Password</label>
                        <div class="input-group input-group--toggle">
                            <i class="bi bi-lock"></i>
                            <input
                                id="password"
                                v-model="form.password"
                                class="form-control"
                                :class="{ 'form-control--error': errors.password }"
                                :type="showPassword ? 'text' : 'password'"
                                autocomplete="current-password"
                                placeholder="Masukkan password"
                            />
                            <button
                                type="button"
                                class="input-group__toggle"
                                :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                                @click="showPassword = !showPassword"
                            >
                                <i :class="showPassword ? 'bi bi-eye-slash' : 'bi bi-eye'"></i>
                            </button>
                        </div>
                        <p v-if="errors.password" class="form-error">{{ errors.password[0] }}</p>
                    </div>

                    <label class="form-check">
                        <input v-model="form.remember" type="checkbox" />
                        Ingat saya di perangkat ini
                    </label>

                    <button type="submit" class="btn btn--primary" :disabled="loading">
                        <span v-if="loading" class="spinner spinner--sm"></span>
                        {{ loading ? 'Memproses...' : 'Masuk' }}
                    </button>
                </form>

                <RouterLink to="/" class="auth__back">
                    <i class="bi bi-arrow-left"></i> Kembali ke beranda
                </RouterLink>
            </div>
        </section>
    </main>
</template>
