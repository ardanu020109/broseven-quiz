<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import PageHeader from '@/components/layout/PageHeader.vue';
import StatCard from '@/components/common/StatCard.vue';
import DataTable from '@/components/common/DataTable.vue';
import Pagination from '@/components/common/Pagination.vue';
import SearchInput from '@/components/common/SearchInput.vue';
import SingleSelect from '@/components/common/SingleSelect.vue';
import EmptyState from '@/components/common/EmptyState.vue';
import { resultApi } from '@/services/resultService';
import { useToast } from '@/composables/useToast';
import { statusMeta, statusOptions } from '@/utils/assignmentMeta';
import { blobErrorMessage, saveBlobResponse } from '@/utils/download';
import { formatDuration } from '@/utils/examMeta';
import { initials, formatNumber } from '@/utils/format';

const props = defineProps({
    id: { type: Number, required: true },
});

const router = useRouter();
const toast = useToast();

const columns = [
    { key: 'rank', label: 'Ranking', sortable: true },
    { key: 'name', label: 'Nama student', sortable: true },
    { key: 'username', label: 'Username' },
    { key: 'correct_count', label: 'Benar' },
    { key: 'wrong_count', label: 'Salah' },
    { key: 'essay_count', label: 'Essay' },
    { key: 'total_score', label: 'Total nilai' },
    { key: 'percentage', label: 'Persentase', sortable: true },
    { key: 'status', label: 'Status', sortable: true },
    { key: 'duration_seconds', label: 'Waktu' },
    { key: 'actions', label: 'Detail', class: 'table__actions' },
];

const summary = ref(null);
const loading = ref(true);
const error = ref('');
const exporting = ref(false);

const table = reactive({ rows: [], meta: null, loading: true, error: '' });
const filters = reactive({ search: '', status: '', student_id: '', page: 1, per_page: 10, sort: 'rank', dir: 'asc' });

const counts = computed(() => summary.value?.counts ?? {});
const scores = computed(() => summary.value?.scores ?? {});
const distribution = computed(() => summary.value?.distribution ?? []);
const maxBucket = computed(() => Math.max(1, ...distribution.value.map((bucket) => bucket.total)));

const barHeight = (total) => `${Math.max(4, Math.round((total / maxBucket.value) * 100))}%`;
const percent = (value) => (value === null || value === undefined ? '-' : `${formatNumber(value)}%`);
const dash = (value) => (value === null || value === undefined ? '-' : value);
const share = (part) => (counts.value.total ? Math.round((part / counts.value.total) * 100) : 0);

const statusRows = computed(() => [
    { key: 'completed', label: 'Selesai', total: counts.value.completed ?? 0, css: '' },
    { key: 'in_progress', label: 'Berlangsung', total: counts.value.in_progress ?? 0, css: '' },
    { key: 'assigned', label: 'Belum dikerjakan', total: counts.value.assigned ?? 0, css: '' },
    { key: 'expired', label: 'Kedaluwarsa', total: counts.value.expired ?? 0, css: 'progress__bar--secondary' },
]);

function buildParams(withPaging) {
    const params = { sort: filters.sort, dir: filters.dir };

    if (withPaging) {
        params.page = filters.page;
        params.per_page = filters.per_page;
    }

    if (filters.search.trim()) params.search = filters.search.trim();
    if (filters.status) params.status = filters.status;
    if (filters.student_id) params.student_id = filters.student_id;

    return params;
}

async function loadSummary() {
    try {
        summary.value = await resultApi.package(props.id);
        error.value = '';
    } catch (e) {
        error.value = e.response?.status === 404 ? 'Paket soal tidak ditemukan.' : e.response?.data?.message ?? 'Hasil tidak dapat dimuat.';
    } finally {
        loading.value = false;
    }
}

let requestId = 0;

async function loadRows() {
    const current = ++requestId;

    table.loading = true;
    table.error = '';

    try {
        const result = await resultApi.rows(props.id, buildParams(true));

        if (current !== requestId) {
            return;
        }

        table.rows = result.data;
        table.meta = result.meta;

        if (result.data.length === 0 && result.meta.current_page > 1) {
            filters.page = result.meta.last_page;
        }
    } catch (e) {
        if (current === requestId) {
            table.error = e.response?.data?.message ?? 'Daftar hasil tidak dapat dimuat.';
        }
    } finally {
        if (current === requestId) {
            table.loading = false;
        }
    }
}

watch(
    () => [filters.search, filters.status, filters.student_id, filters.per_page],
    () => {
        filters.page = 1;
    }
);

watch(() => [filters.search, filters.status, filters.student_id, filters.per_page, filters.page, filters.sort, filters.dir], loadRows);

onMounted(() => {
    loadSummary();
    loadRows();
});

function onSort(key) {
    if (key === 'rank') {
        filters.sort = 'rank';
        filters.dir = 'asc';

        return;
    }

    if (filters.sort === key) {
        filters.dir = filters.dir === 'asc' ? 'desc' : 'asc';
    } else {
        filters.sort = key;
        filters.dir = key === 'percentage' ? 'desc' : 'asc';
    }
}

const hasFilter = () => Boolean(filters.search.trim() || filters.status || filters.student_id);

function clearFilters() {
    filters.search = '';
    filters.status = '';
    filters.student_id = '';
}

async function exportExcel() {
    exporting.value = true;

    try {
        saveBlobResponse(await resultApi.exportFile(props.id, buildParams(false)), 'hasil-ujian.xlsx');
    } catch (e) {
        toast.error(await blobErrorMessage(e, 'Gagal mengekspor hasil.'));
    } finally {
        exporting.value = false;
    }
}
</script>

<template>
    <div>
        <PageHeader
            :title="summary?.package.title ?? 'Hasil Ujian'"
            :breadcrumbs="[{ label: 'Dashboard', to: '/teacher' }, { label: 'Pemeriksaan', to: '/teacher/results' }, { label: summary?.package.title ?? 'Hasil' }]"
        >
            <button v-if="summary" type="button" class="btn btn--primary btn--sm" :disabled="exporting" @click="exportExcel">
                <span v-if="exporting" class="spinner spinner--sm"></span>
                <i v-else class="bi bi-file-earmark-arrow-down"></i> Export Excel
            </button>
        </PageHeader>

        <div v-if="loading" class="state-block" role="status"><span class="spinner"></span><p>Memuat hasil...</p></div>

        <div v-else-if="error" class="state-block" role="alert">
            <h3>Gagal memuat</h3>
            <p>{{ error }}</p>
            <div class="info-actions">
                <button type="button" class="btn btn--ghost btn--sm" @click="router.push('/teacher/results')">Kembali ke daftar</button>
                <button type="button" class="btn btn--primary btn--sm" @click="loadSummary"><i class="bi bi-arrow-clockwise"></i> Coba lagi</button>
            </div>
        </div>

        <template v-else-if="summary">
            <div class="stat-grid">
                <StatCard icon="people" label="Total Student" :value="counts.total" :hint="`${counts.completed} selesai · ${counts.in_progress} berlangsung`" />
                <StatCard icon="graph-up-arrow" label="Rata-rata Nilai" :value="percent(scores.average)" :hint="`${scores.graded} ujian dinilai`" tone="accent" />
                <StatCard icon="trophy" label="Nilai Tertinggi" :value="percent(scores.highest)" :hint="`Terendah ${percent(scores.lowest)}`" tone="secondary" />
                <StatCard icon="patch-check" label="Tingkat Kelulusan" :value="percent(scores.pass_rate)" :hint="`${scores.passed} lulus · KKM ${summary.package.passing_score}%`" tone="dark" />
            </div>

            <div class="dash-grid">
                <section class="panel">
                    <h2 class="panel__title">Distribusi nilai</h2>
                    <p class="panel__lead">Jumlah student berdasarkan rentang persentase nilai.</p>

                    <p v-if="!scores.graded" class="muted">Belum ada ujian yang dinilai.</p>
                    <div v-else class="bar-chart bar-chart--5" role="img" aria-label="Grafik distribusi nilai">
                        <div v-for="bucket in distribution" :key="bucket.label" class="bar-chart__col">
                            <span class="bar-chart__value">{{ bucket.total }}</span>
                            <div class="bar-chart__bar" :style="{ '--h': barHeight(bucket.total) }"></div>
                            <span class="bar-chart__label">{{ bucket.label }}</span>
                        </div>
                    </div>
                </section>

                <section class="panel">
                    <h2 class="panel__title">Status pengerjaan</h2>
                    <p class="panel__lead">{{ summary.package.questions_count }} soal · durasi {{ summary.package.duration_minutes }} menit</p>

                    <div class="status-list">
                        <div v-for="item in statusRows" :key="item.key">
                            <div class="progress__head"><span>{{ item.label }}</span><small>{{ item.total }} student</small></div>
                            <div class="progress__track"><div class="progress__bar" :class="item.css" :style="{ '--w': `${share(item.total)}%` }"></div></div>
                        </div>
                    </div>
                </section>
            </div>

            <div class="toolbar">
                <div class="toolbar__filters">
                    <SearchInput v-model="filters.search" placeholder="Cari nama atau username student..." />
                    <SingleSelect v-model="filters.student_id" :options="summary.students" sub-key="username" placeholder="Semua student" clearable />
                    <SingleSelect v-model="filters.status" :options="statusOptions" label-key="label" value-key="value" placeholder="Semua status" :searchable="false" clearable />
                    <button v-if="hasFilter()" type="button" class="btn btn--ghost btn--sm" @click="clearFilters">
                        <i class="bi bi-x-circle"></i> Reset filter
                    </button>
                </div>
            </div>

            <section class="panel table-card">
                <DataTable
                    :columns="columns"
                    :rows="table.rows"
                    :loading="table.loading"
                    :error="table.error"
                    :sort-by="filters.sort"
                    :sort-dir="filters.dir"
                    @sort="onSort"
                    @retry="loadRows"
                >
                    <template #cell-rank="{ row }">
                        <span v-if="row.rank" class="rank" :class="`rank--${row.rank}`">
                            <i v-if="row.rank <= 3" class="bi bi-trophy-fill"></i>
                            <template v-else>{{ row.rank }}</template>
                        </span>
                        <span v-else class="muted">-</span>
                    </template>

                    <template #cell-name="{ row }">
                        <div class="account-cell">
                            <span class="avatar avatar--sm">
                                <img v-if="row.profile_photo_url" :src="row.profile_photo_url" :alt="row.name" />
                                <template v-else>{{ initials(row.name) }}</template>
                            </span>
                            <strong>{{ row.name }}</strong>
                        </div>
                    </template>

                    <template #cell-username="{ row }"><span class="muted">@{{ row.username }}</span></template>
                    <template #cell-correct_count="{ row }">{{ dash(row.correct_count) }}</template>
                    <template #cell-wrong_count="{ row }">{{ dash(row.wrong_count) }}</template>
                    <template #cell-essay_count="{ row }">{{ dash(row.essay_count) }}</template>

                    <template #cell-total_score="{ row }">
                        <span v-if="row.graded">{{ formatNumber(row.total_score) }} / {{ formatNumber(row.max_score) }}</span>
                        <span v-else class="muted">-</span>
                    </template>

                    <template #cell-percentage="{ row }">
                        <div v-if="row.graded" class="score-cell">
                            <strong>{{ formatNumber(row.percentage) }}%</strong>
                            <span class="badge" :class="row.passed ? 'badge--success' : 'badge--danger'">{{ row.passed ? 'Lulus' : 'Belum lulus' }}</span>
                        </div>
                        <span v-else class="muted">-</span>
                    </template>

                    <template #cell-status="{ row }">
                        <span class="badge" :class="statusMeta[row.status].css">{{ statusMeta[row.status].label }}</span>
                    </template>

                    <template #cell-duration_seconds="{ row }">{{ formatDuration(row.duration_seconds) }}</template>

                    <template #cell-actions="{ row }">
                        <RouterLink v-if="row.attempt_id && row.status === 'completed'" :to="`/teacher/results/attempts/${row.attempt_id}`" class="btn btn--ghost btn--sm">
                            <i class="bi bi-eye"></i> Detail
                        </RouterLink>
                        <span v-else class="muted" title="Belum dikumpulkan"><i class="bi bi-dash-lg"></i></span>
                    </template>

                    <template #empty>
                        <EmptyState v-if="hasFilter()" icon="search" title="Tidak ada hasil" text="Tidak ada data yang cocok dengan pencarian atau filter Anda.">
                            <button type="button" class="btn btn--ghost btn--sm" @click="clearFilters">Reset filter</button>
                        </EmptyState>
                        <EmptyState v-else icon="send" title="Belum ada assignment" text="Paket ini belum diberikan kepada student mana pun.">
                            <RouterLink to="/teacher/assignments" class="btn btn--primary btn--sm"><i class="bi bi-send"></i> Buat Assignment</RouterLink>
                        </EmptyState>
                    </template>
                </DataTable>

                <Pagination :meta="table.meta" @page="filters.page = $event" @per-page="filters.per_page = $event" />
            </section>
        </template>
    </div>
</template>
