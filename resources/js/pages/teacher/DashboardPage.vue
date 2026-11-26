<script setup>
import { computed, onMounted, ref } from 'vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import StatCard from '@/components/common/StatCard.vue';
import { useAuth } from '@/composables/useAuth';
import { getTeacherDashboard } from '@/services/dashboardService';
import { activityIcon } from '@/utils/activity';
import { formatWeekday, timeAgo } from '@/utils/format';

const { user } = useAuth();

const data = ref(null);
const loading = ref(true);
const error = ref('');

const counts = computed(() => data.value?.counts ?? {});
const top = computed(() => data.value?.top_student ?? null);
const logins = computed(() => data.value?.charts.logins ?? []);
const activities = computed(() => data.value?.recent_activities ?? []);
const maxLogin = computed(() => Math.max(1, ...logins.value.map((day) => day.total)));

const barHeight = (total) => `${Math.max(4, Math.round((total / maxLogin.value) * 100))}%`;
const percent = (part, total) => (total ? Math.round((part / total) * 100) : 0);
const average = computed(() => (counts.value.average_score == null ? '-' : `${counts.value.average_score}%`));

async function load() {
    loading.value = true;
    error.value = '';

    try {
        data.value = await getTeacherDashboard();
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
            :subtitle="`Halo, ${user?.name ?? ''}. Ringkasan ruang kerja Anda.`"
            :breadcrumbs="[{ label: 'Dashboard' }]"
        >
            <RouterLink to="/teacher/students" class="btn btn--primary btn--sm">
                <i class="bi bi-mortarboard"></i> Kelola Student
            </RouterLink>
        </PageHeader>

        <div v-if="error" class="state-block" role="alert">
            <h3>Gagal memuat</h3>
            <p>{{ error }}</p>
            <button type="button" class="btn btn--primary" @click="load"><i class="bi bi-arrow-clockwise"></i> Coba lagi</button>
        </div>

        <template v-else>
            <div class="stat-grid">
                <StatCard icon="mortarboard" label="Total Student" :value="counts.students_total" :hint="`${counts.students_active ?? 0} aktif`" :loading="loading" />
                <StatCard icon="journal-text" label="Paket Soal" :value="counts.packages_total" tone="accent" :loading="loading" />
                <StatCard icon="question-circle" label="Total Soal" :value="counts.questions_total" tone="secondary" :loading="loading" />
                <StatCard icon="send" label="Total Assignment" :value="counts.assignments_total" tone="dark" :loading="loading" />
                <StatCard icon="hourglass-split" label="Ujian Berlangsung" :value="counts.exams_in_progress" :loading="loading" />
                <StatCard icon="check2-square" label="Ujian Selesai" :value="counts.exams_completed" tone="accent" :loading="loading" />
                <StatCard icon="graph-up-arrow" label="Rata-rata Nilai" :value="average" tone="secondary" :loading="loading" />
                <StatCard
                    icon="trophy"
                    label="Nilai Tertinggi"
                    :value="top ? `${top.percentage}%` : '-'"
                    :hint="top ? top.name : 'Belum ada hasil ujian'"
                    tone="dark"
                    :loading="loading"
                />
            </div>

            <div class="dash-grid">
                <section class="panel">
                    <h2 class="panel__title">Login student 7 hari terakhir</h2>
                    <p class="panel__lead">Jumlah login student milik Anda per hari.</p>

                    <div v-if="loading" class="state-block"><span class="spinner"></span></div>
                    <div v-else class="bar-chart" role="img" aria-label="Grafik login student 7 hari terakhir">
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
                    <h2 class="panel__title">Student aktif</h2>
                    <p class="panel__lead">Persentase akun student Anda yang aktif.</p>

                    <div class="progress__head">
                        <span>Aktif</span>
                        <small>{{ counts.students_active ?? 0 }} dari {{ counts.students_total ?? 0 }}</small>
                    </div>
                    <div class="progress__track">
                        <div class="progress__bar" :style="{ '--w': `${percent(counts.students_active, counts.students_total)}%` }"></div>
                    </div>
                </section>
            </div>

            <section class="panel">
                <h2 class="panel__title">Aktivitas terbaru</h2>
                <p class="panel__lead">Aktivitas Anda dan student milik Anda.</p>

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
