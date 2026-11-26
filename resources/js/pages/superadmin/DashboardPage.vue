<script setup>
import { computed, onMounted, ref } from 'vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import StatCard from '@/components/common/StatCard.vue';
import { useAuth } from '@/composables/useAuth';
import { getDashboard } from '@/services/dashboardService';
import { activityIcon } from '@/utils/activity';
import { formatWeekday, timeAgo } from '@/utils/format';

const { user } = useAuth();

const data = ref(null);
const loading = ref(true);
const error = ref('');

const counts = computed(() => data.value?.counts ?? {});
const logins = computed(() => data.value?.charts.logins ?? []);
const activities = computed(() => data.value?.recent_activities ?? []);
const maxLogin = computed(() => Math.max(1, ...logins.value.map((day) => day.total)));

const barHeight = (total) => `${Math.max(4, Math.round((total / maxLogin.value) * 100))}%`;
const percent = (part, total) => (total ? Math.round((part / total) * 100) : 0);

async function load() {
    loading.value = true;
    error.value = '';

    try {
        data.value = await getDashboard();
    } catch (e) {
        error.value = e.response?.data?.message ?? 'Data dashboard tidak dapat dimuat.';
    } finally {
        loading.value = false;
    }
}

onMounted(load);
</script>

<template>
    <div>
        <PageHeader
            title="Dashboard"
            :subtitle="`Selamat datang, ${user?.name ?? ''}. Ringkasan aktivitas BroSeven! Quiz.`"
            :breadcrumbs="[{ label: 'Dashboard' }]"
        />

        <div v-if="error" class="state-block" role="alert">
            <h3>Gagal memuat</h3>
            <p>{{ error }}</p>
            <button type="button" class="btn btn--primary" @click="load"><i class="bi bi-arrow-clockwise"></i> Coba lagi</button>
        </div>

        <template v-else>
            <div v-if="counts.students_unassigned > 0" class="dash-alert">
                <span><i class="bi bi-exclamation-triangle"></i> {{ counts.students_unassigned }} student belum ditetapkan ke teacher.</span>
                <RouterLink :to="{ path: '/superadmin/students', query: { teacher_id: 'none' } }" class="btn btn--ghost btn--sm">
                    Tetapkan sekarang
                </RouterLink>
            </div>

            <div class="stat-grid">
                <StatCard icon="person-workspace" label="Total Teacher" :value="counts.teachers_total" :loading="loading" />
                <StatCard icon="mortarboard" label="Total Student" :value="counts.students_total" tone="secondary" :loading="loading" />
                <StatCard icon="person-check" label="Teacher Aktif" :value="counts.teachers_active" tone="accent" :loading="loading" />
                <StatCard icon="person-x" label="Teacher Nonaktif" :value="counts.teachers_inactive" tone="dark" :loading="loading" />
                <StatCard icon="people" label="Student Aktif" :value="counts.students_active" :loading="loading" />
                <StatCard icon="person-slash" label="Student Nonaktif" :value="counts.students_inactive" tone="secondary" :loading="loading" />
                <StatCard icon="journal-text" label="Total Paket Soal" :value="counts.packages_total" tone="accent" :loading="loading" />
                <StatCard icon="check2-square" label="Ujian Diselesaikan" :value="counts.exams_completed" tone="dark" :loading="loading" />
            </div>

            <div class="dash-grid">
                <section class="panel">
                    <h2 class="panel__title">Login 7 hari terakhir</h2>
                    <p class="panel__lead">Jumlah login seluruh pengguna per hari.</p>

                    <div v-if="loading" class="state-block"><span class="spinner"></span></div>
                    <div v-else class="bar-chart" role="img" aria-label="Grafik jumlah login 7 hari terakhir">
                        <div
                            v-for="(day, index) in logins"
                            :key="day.date"
                            class="bar-chart__col"
                            :class="{ 'bar-chart__col--today': index === logins.length - 1 }"
                        >
                            <span class="bar-chart__value">{{ day.total }}</span>
                            <div class="bar-chart__bar" :style="{ '--h': barHeight(day.total) }"></div>
                            <span class="bar-chart__label">{{ formatWeekday(day.date) }}</span>
                        </div>
                    </div>
                </section>

                <section class="panel">
                    <h2 class="panel__title">Komposisi akun</h2>
                    <p class="panel__lead">Persentase akun yang aktif.</p>

                    <div class="progress-list">
                        <div>
                            <div class="progress__head">
                                <span>Teacher aktif</span>
                                <small>{{ counts.teachers_active ?? 0 }} dari {{ counts.teachers_total ?? 0 }}</small>
                            </div>
                            <div class="progress__track">
                                <div class="progress__bar" :style="{ '--w': `${percent(counts.teachers_active, counts.teachers_total)}%` }"></div>
                            </div>
                        </div>

                        <div>
                            <div class="progress__head">
                                <span>Student aktif</span>
                                <small>{{ counts.students_active ?? 0 }} dari {{ counts.students_total ?? 0 }}</small>
                            </div>
                            <div class="progress__track">
                                <div class="progress__bar progress__bar--secondary" :style="{ '--w': `${percent(counts.students_active, counts.students_total)}%` }"></div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <section class="panel">
                <h2 class="panel__title">Aktivitas terbaru</h2>
                <p class="panel__lead">10 aktivitas terakhir di seluruh sistem.</p>

                <div v-if="loading" class="state-block"><span class="spinner"></span></div>
                <p v-else-if="!activities.length" class="muted">Belum ada aktivitas tercatat.</p>
                <div v-else class="activity-list">
                    <div v-for="item in activities" :key="item.id" class="activity-item">
                        <span class="activity-item__icon"><i :class="`bi bi-${activityIcon(item.action)}`"></i></span>
                        <div class="activity-item__text">
                            {{ item.description }}
                            <div class="activity-item__meta">{{ timeAgo(item.created_at) }}</div>
                        </div>
                    </div>
                </div>
            </section>
        </template>
    </div>
</template>
