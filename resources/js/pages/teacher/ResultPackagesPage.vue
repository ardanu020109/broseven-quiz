<script setup>
import { onMounted, reactive, watch } from 'vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import SearchInput from '@/components/common/SearchInput.vue';
import Pagination from '@/components/common/Pagination.vue';
import EmptyState from '@/components/common/EmptyState.vue';
import { resultApi } from '@/services/resultService';

const state = reactive({ rows: [], meta: null, loading: true, error: '' });
const filters = reactive({ search: '', page: 1, per_page: 6 });

let requestId = 0;

async function load() {
    const current = ++requestId;

    state.loading = true;
    state.error = '';

    try {
        const params = { page: filters.page, per_page: filters.per_page };

        if (filters.search.trim()) params.search = filters.search.trim();

        const result = await resultApi.packages(params);

        if (current !== requestId) {
            return;
        }

        state.rows = result.data;
        state.meta = result.meta;

        if (result.data.length === 0 && result.meta.current_page > 1) {
            filters.page = result.meta.last_page;
        }
    } catch (error) {
        if (current === requestId) {
            state.error = error.response?.data?.message ?? 'Paket soal tidak dapat dimuat.';
        }
    } finally {
        if (current === requestId) {
            state.loading = false;
        }
    }
}

watch(
    () => [filters.search, filters.per_page],
    () => {
        filters.page = 1;
    }
);

watch(() => [filters.search, filters.per_page, filters.page], load);

onMounted(load);

const percent = (value) => (value === null || value === undefined ? '-' : `${value}%`);
</script>

<template>
    <div>
        <PageHeader
            title="Pemeriksaan"
            subtitle="Pilih paket soal untuk melihat hasil, ranking, dan memeriksa jawaban student."
            :breadcrumbs="[{ label: 'Dashboard', to: '/teacher' }, { label: 'Pemeriksaan' }]"
        />

        <div class="toolbar">
            <div class="toolbar__filters">
                <SearchInput v-model="filters.search" placeholder="Cari judul paket soal..." />
            </div>
        </div>

        <div v-if="state.loading" class="package-grid">
            <div v-for="n in 3" :key="n" class="package-card package-card--skeleton">
                <span class="skeleton" style="width: 40%"></span>
                <span class="skeleton" style="height: 22px"></span>
                <span class="skeleton"></span>
                <span class="skeleton" style="width: 70%"></span>
            </div>
        </div>

        <div v-else-if="state.error" class="state-block" role="alert">
            <p>{{ state.error }}</p>
            <button type="button" class="btn btn--primary btn--sm" @click="load"><i class="bi bi-arrow-clockwise"></i> Coba lagi</button>
        </div>

        <template v-else>
            <EmptyState v-if="!state.rows.length && filters.search" icon="search" title="Tidak ada hasil" text="Tidak ada paket soal yang cocok dengan pencarian Anda.">
                <button type="button" class="btn btn--ghost btn--sm" @click="filters.search = ''">Reset pencarian</button>
            </EmptyState>

            <EmptyState v-else-if="!state.rows.length" icon="clipboard-check" title="Belum ada paket soal" text="Buat paket soal dan berikan kepada student untuk melihat hasilnya di sini.">
                <RouterLink to="/teacher/question-packages" class="btn btn--primary btn--sm"><i class="bi bi-journal-text"></i> Ke Paket Soal</RouterLink>
            </EmptyState>

            <div v-else class="package-grid">
                <article v-for="pkg in state.rows" :key="pkg.id" class="package-card" :class="{ 'is-inactive': !pkg.is_active }">
                    <div class="package-card__head">
                        <span v-if="pkg.category" class="badge">{{ pkg.category }}</span>
                        <span v-else class="badge badge--muted">Tanpa kategori</span>
                        <span class="badge" :class="pkg.is_active ? 'badge--success' : 'badge--muted'">{{ pkg.is_active ? 'Aktif' : 'Nonaktif' }}</span>
                    </div>

                    <h3 class="package-card__title">
                        <RouterLink :to="`/teacher/results/packages/${pkg.id}`">{{ pkg.title }}</RouterLink>
                    </h3>

                    <ul class="package-card__meta">
                        <li><i class="bi bi-people"></i>{{ pkg.students_total }} student</li>
                        <li><i class="bi bi-check2-square"></i>{{ pkg.completed_total }} selesai</li>
                        <li><i class="bi bi-graph-up-arrow"></i>Rata-rata {{ percent(pkg.average_percentage) }}</li>
                        <li><i class="bi bi-trophy"></i>Tertinggi {{ percent(pkg.highest_percentage) }}</li>
                    </ul>

                    <footer class="package-card__footer">
                        <span class="muted">{{ pkg.questions_count }} soal · KKM {{ pkg.passing_score }}%</span>
                        <RouterLink :to="`/teacher/results/packages/${pkg.id}`" class="btn btn--primary btn--sm">
                            <i class="bi bi-bar-chart-line"></i> Lihat hasil
                        </RouterLink>
                    </footer>
                </article>
            </div>

            <section v-if="state.rows.length" class="panel table-card" style="margin-top: var(--space-4)">
                <Pagination :meta="state.meta" :per-page-options="[6, 12, 24]" @page="filters.page = $event" @per-page="filters.per_page = $event" />
            </section>
        </template>
    </div>
</template>
