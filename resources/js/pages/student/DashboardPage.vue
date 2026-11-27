<script setup>
import { computed, onMounted, ref } from 'vue';
import StatCard from '@/components/common/StatCard.vue';
import AssignmentCard from '@/components/student/AssignmentCard.vue';
import { useAuth } from '@/composables/useAuth';
import { studentApi } from '@/services/studentService';
import { activityIcon } from '@/utils/activity';
import { formatDateTime, timeAgo } from '@/utils/format';

const { user } = useAuth();

const data = ref(null);
const loading = ref(true);
const error = ref('');

const counts = computed(() => data.value?.counts ?? {});
const scores = computed(() => data.value?.scores ?? {});
const upcoming = computed(() => data.value?.upcoming ?? []);
const recent = computed(() => data.value?.recent_results ?? []);
const activities = computed(() => data.value?.recent_activities ?? []);
const last = computed(() => data.value?.last_activity ?? null);

const show = (value, suffix = '') => (value === null || value === undefined ? '-' : `${value}${suffix}`);

const heroText = computed(() => {
    if (counts.value.in_progress) {
        return `Anda punya ${counts.value.in_progress} ujian yang sedang berlangsung. Lanjutkan sekarang agar waktu tidak terbuang.`;
    }

    if (counts.value.not_started) {
        return `Ada ${counts.value.not_started} ujian yang menunggu Anda. Siapkan diri dan semangat mengerjakan!`;
    }

    return 'Belum ada ujian yang perlu dikerjakan. Tetap semangat belajar!';
});

async function load() {
    loading.value = true;
    error.value = '';

    try {
        data.value = await studentApi.dashboard();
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
        <section class="s-hero">
            <div>
                <h1>Halo, {{ user?.name }}!</h1>
                <p>{{ heroText }}</p>
            </div>
            <RouterLink to="/student/assignments" class="btn btn--light btn--lg">
                <i class="bi bi-journal-check"></i> Lihat Daftar Ujian
            </RouterLink>
        </section>

        <div v-if="error" class="state-block" role="alert">
            <h3>Gagal memuat</h3>
            <p>{{ error }}</p>
            <button type="button" class="btn btn--primary" @click="load"><i class="bi bi-arrow-clockwise"></i> Coba lagi</button>
        </div>

        <template v-else>
            <div class="stat-grid">
                <StatCard icon="journal-text" label="Total Assignment" :value="counts.total" :loading="loading" />
                <StatCard icon="hourglass-top" label="Belum Dikerjakan" :value="counts.not_started" tone="accent" :loading="loading" />
                <StatCard icon="hourglass-split" label="Sedang Berlangsung" :value="counts.in_progress" tone="secondary" :loading="loading" />
                <StatCard icon="check2-square" label="Selesai" :value="counts.completed" tone="dark" :loading="loading" />
                <StatCard icon="calculator" label="Total Nilai" :value="show(scores.total)" :hint="scores.graded ? `${scores.graded} ujian dinilai` : 'Belum ada nilai'" :loading="loading" />
                <StatCard icon="graph-up-arrow" label="Rata-rata Nilai" :value="show(scores.average, '%')" tone="accent" :loading="loading" />
                <StatCard icon="trophy" label="Nilai Tertinggi" :value="show(scores.highest, '%')" tone="secondary" :loading="loading" />
                <StatCard
                    icon="clock-history"
                    label="Aktivitas Terakhir"
                    :value="last ? (last.kind === 'submitted' ? 'Dikumpulkan' : 'Dimulai') : '-'"
                    :hint="last ? `${last.title ?? ''} · ${formatDateTime(last.at)}` : 'Belum ada ujian'"
                    tone="dark"
                    :loading="loading"
                />
            </div>

            <section class="panel" style="margin-bottom: var(--space-4)">
                <div class="panel__head">
                    <div>
                        <h2 class="panel__title">Ujian untuk Anda</h2>
                        <p class="panel__lead" style="margin-bottom: 0">Ujian yang sedang berlangsung dan yang menunggu untuk dikerjakan.</p>
                    </div>
                </div>

                <div v-if="loading" class="state-block"><span class="spinner"></span></div>
                <p v-else-if="!upcoming.length" class="muted">Tidak ada ujian yang perlu dikerjakan saat ini.</p>
                <div v-else class="exam-grid exam-grid--compact">
                    <AssignmentCard v-for="item in upcoming" :key="item.id" :item="item" @changed="load" />
                </div>
            </section>

            <div class="dash-grid" style="margin-bottom: 0">
                <section class="panel">
                    <div class="panel__head">
                        <div>
                            <h2 class="panel__title">Hasil terbaru</h2>
                            <p class="panel__lead" style="margin-bottom: 0">Nilai dari ujian yang sudah diperiksa.</p>
                        </div>
                        <RouterLink to="/student/results" class="btn btn--ghost btn--sm">Lihat semua</RouterLink>
                    </div>

                    <div v-if="loading" class="state-block"><span class="spinner"></span></div>
                    <p v-else-if="!recent.length" class="muted">Belum ada hasil ujian.</p>
                    <div v-else class="item-list">
                        <RouterLink v-for="item in recent" :key="item.id" :to="'/student/results/' + item.id" class="item-card result-link">
                            <div class="item-card__body">
                                <p class="item-card__title">{{ item.title }}</p>
                                <p class="item-card__text">{{ formatDateTime(item.submitted_at) }}</p>
                            </div>
                            <span class="badge" :class="item.passed ? 'badge--success' : 'badge--danger'">{{ item.percentage }}%</span>
                        </RouterLink>
                    </div>
                </section>

                <section class="panel">
                    <h2 class="panel__title">Aktivitas terakhir</h2>
                    <p class="panel__lead">Riwayat aktivitas ujian Anda.</p>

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
            </div>
        </template>
    </div>
</template>
