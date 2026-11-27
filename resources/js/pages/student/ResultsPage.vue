<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import StatCard from '@/components/common/StatCard.vue';
import DataTable from '@/components/common/DataTable.vue';
import Pagination from '@/components/common/Pagination.vue';
import SearchInput from '@/components/common/SearchInput.vue';
import SingleSelect from '@/components/common/SingleSelect.vue';
import EmptyState from '@/components/common/EmptyState.vue';
import { studentApi } from '@/services/studentService';
import { formatDate, formatDateTime, formatNumber } from '@/utils/format';

const columns = [
    { key: 'title', label: 'Paket soal' },
    { key: 'submitted_at', label: 'Tanggal pengerjaan', sortable: true },
    { key: 'question_count', label: 'Soal' },
    { key: 'correct_count', label: 'Benar' },
    { key: 'wrong_count', label: 'Salah' },
    { key: 'percentage', label: 'Nilai', sortable: true },
    { key: 'actions', label: 'Detail', class: 'table__actions' },
];

const resultOptions = [
    { value: 'passed', label: 'Lulus' },
    { value: 'failed', label: 'Belum lulus' },
    { value: 'pending', label: 'Menunggu pemeriksaan' },
];

const state = reactive({ rows: [], meta: null, loading: true, error: '' });
const summary = ref(null);
const filters = reactive({ search: '', result: '', page: 1, per_page: 10, sort: 'submitted_at', dir: 'desc' });

const trend = computed(() => summary.value?.trend ?? []);

const dash = (value) => (value === null || value === undefined ? '-' : value);
const percent = (value) => (value === null || value === undefined ? '-' : `${formatNumber(value)}%`);
const shortDate = (iso) => formatDate(iso).slice(0, 5);

let requestId = 0;

async function load() {
    const current = ++requestId;

    state.loading = true;
    state.error = '';

    try {
        const params = { page: filters.page, per_page: filters.per_page, sort: filters.sort, dir: filters.dir };

        if (filters.search.trim()) params.search = filters.search.trim();
        if (filters.result) params.result = filters.result;

        const result = await studentApi.results(params);

        if (current !== requestId) {
            return;
        }

        state.rows = result.data;
        state.meta = result.meta;
        summary.value = result.summary;

        if (result.data.length === 0 && result.meta.current_page > 1) {
            filters.page = result.meta.last_page;
        }
    } catch (error) {
        if (current === requestId) {
            state.error = error.response?.data?.message ?? 'Riwayat ujian tidak dapat dimuat.';
        }
    } finally {
        if (current === requestId) {
            state.loading = false;
        }
    }
}

watch(
    () => [filters.search, filters.result, filters.per_page],
    () => {
        filters.page = 1;
    }
);

watch(() => [filters.search, filters.result, filters.per_page, filters.page, filters.sort, filters.dir], load);

onMounted(load);

function onSort(key) {
    if (filters.sort === key) {
        filters.dir = filters.dir === 'asc' ? 'desc' : 'asc';
    } else {
        filters.sort = key;
        filters.dir = 'desc';
    }
}

const hasFilter = () => Boolean(filters.search.trim() || filters.result);

function clearFilters() {
    filters.search = '';
    filters.result = '';
}
</script>

<template>
    <div>
        <PageHeader
            title="Riwayat & Hasil Ujian"
            :subtitle="summary ? `${summary.total} ujian telah Anda selesaikan` : ''"
            :breadcrumbs="[{ label: 'Dashboard', to: '/student' }, { label: 'Riwayat & Hasil' }]"
        />

        <div class="stat-grid">
            <StatCard icon="check2-square" label="Ujian Selesai" :value="summary?.total ?? 0" :loading="state.loading && !summary" />
            <StatCard icon="graph-up-arrow" label="Rata-rata Nilai" :value="percent(summary?.average)" tone="accent" :loading="state.loading && !summary" />
            <StatCard icon="trophy" label="Nilai Tertinggi" :value="percent(summary?.highest)" tone="secondary" :loading="state.loading && !summary" />
            <StatCard icon="patch-check" label="Lulus" :value="summary ? `${summary.passed} / ${summary.graded}` : '-'" hint="Dari ujian yang sudah dinilai" tone="dark" :loading="state.loading && !summary" />
        </div>

        <section v-if="trend.length" class="panel" style="margin-bottom: var(--space-4)">
            <h2 class="panel__title">Tren nilai</h2>
            <p class="panel__lead">Persentase nilai pada {{ trend.length }} ujian terakhir. Klik batang untuk melihat detail.</p>

            <div class="bar-chart bar-chart--auto" role="img" aria-label="Grafik tren nilai ujian terakhir">
                <RouterLink
                    v-for="item in trend"
                    :key="item.id"
                    :to="'/student/results/' + item.id"
                    class="bar-chart__col bar-chart__col--link"
                    :class="{ 'bar-chart__col--fail': !item.passed }"
                    :title="item.title + ' - ' + item.percentage + '%'"
                >
                    <span class="bar-chart__value">{{ item.percentage }}</span>
                    <div class="bar-chart__bar" :style="{ '--h': Math.max(4, item.percentage) + '%' }"></div>
                    <span class="bar-chart__label">{{ shortDate(item.submitted_at) }}</span>
                </RouterLink>
            </div>

            <div class="chart-legend">
                <span><i></i> Lulus</span>
                <span><i class="is-fail"></i> Belum lulus</span>
            </div>
        </section>

        <div class="toolbar">
            <div class="toolbar__filters">
                <SearchInput v-model="filters.search" placeholder="Cari judul paket soal..." />
                <SingleSelect v-model="filters.result" :options="resultOptions" label-key="label" value-key="value" placeholder="Semua hasil" :searchable="false" clearable />
                <button v-if="hasFilter()" type="button" class="btn btn--ghost btn--sm" @click="clearFilters">
                    <i class="bi bi-x-circle"></i> Reset filter
                </button>
            </div>
        </div>

        <section class="panel table-card">
            <DataTable
                :columns="columns"
                :rows="state.rows"
                :loading="state.loading"
                :error="state.error"
                :sort-by="filters.sort"
                :sort-dir="filters.dir"
                @sort="onSort"
                @retry="load"
            >
                <template #cell-title="{ row }">
                    <RouterLink :to="'/student/results/' + row.id" class="title-link">{{ row.title }}</RouterLink>
                    <small class="cell-sub">{{ row.teacher_name }}</small>
                </template>

                <template #cell-submitted_at="{ row }">{{ formatDateTime(row.submitted_at) }}</template>
                <template #cell-correct_count="{ row }">{{ dash(row.correct_count) }}</template>
                <template #cell-wrong_count="{ row }">{{ dash(row.wrong_count) }}</template>

                <template #cell-percentage="{ row }">
                    <div v-if="row.graded" class="score-cell">
                        <strong>{{ formatNumber(row.percentage) }}%</strong>
                        <span class="badge" :class="row.passed ? 'badge--success' : 'badge--danger'">{{ row.passed ? 'Lulus' : 'Belum lulus' }}</span>
                    </div>
                    <span v-else class="badge badge--warning"><i class="bi bi-hourglass-split"></i> Menunggu pemeriksaan</span>
                </template>

                <template #cell-actions="{ row }">
                    <RouterLink :to="'/student/results/' + row.id" class="btn btn--ghost btn--sm"><i class="bi bi-eye"></i> Lihat hasil</RouterLink>
                </template>

                <template #empty>
                    <EmptyState v-if="hasFilter()" icon="search" title="Tidak ada hasil" text="Tidak ada riwayat yang cocok dengan pencarian atau filter Anda.">
                        <button type="button" class="btn btn--ghost btn--sm" @click="clearFilters">Reset filter</button>
                    </EmptyState>
                    <EmptyState v-else icon="clipboard-data" title="Belum ada riwayat ujian" text="Hasil akan muncul di sini setelah Anda menyelesaikan ujian.">
                        <RouterLink to="/student/assignments" class="btn btn--primary btn--sm"><i class="bi bi-journal-check"></i> Lihat Daftar Ujian</RouterLink>
                    </EmptyState>
                </template>
            </DataTable>

            <Pagination :meta="state.meta" @page="filters.page = $event" @per-page="filters.per_page = $event" />
        </section>
    </div>
</template>
