<script setup>
import { onMounted, reactive, watch } from 'vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import SearchInput from '@/components/common/SearchInput.vue';
import SingleSelect from '@/components/common/SingleSelect.vue';
import Pagination from '@/components/common/Pagination.vue';
import EmptyState from '@/components/common/EmptyState.vue';
import AssignmentCard from '@/components/student/AssignmentCard.vue';
import { studentApi } from '@/services/studentService';
import { studentStatusOptions } from '@/utils/examMeta';

const state = reactive({ rows: [], meta: null, loading: true, error: '' });
const filters = reactive({ search: '', status: '', page: 1, per_page: 6 });

let requestId = 0;

async function load() {
    const current = ++requestId;

    state.loading = true;
    state.error = '';

    try {
        const params = { page: filters.page, per_page: filters.per_page };

        if (filters.search.trim()) params.search = filters.search.trim();
        if (filters.status) params.status = filters.status;

        const result = await studentApi.assignments(params);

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
            state.error = error.response?.data?.message ?? 'Daftar ujian tidak dapat dimuat.';
        }
    } finally {
        if (current === requestId) {
            state.loading = false;
        }
    }
}

watch(
    () => [filters.search, filters.status, filters.per_page],
    () => {
        filters.page = 1;
    }
);

watch(() => [filters.search, filters.status, filters.per_page, filters.page], load);

onMounted(load);

const hasFilter = () => Boolean(filters.search.trim() || filters.status);

function clearFilters() {
    filters.search = '';
    filters.status = '';
}
</script>

<template>
    <div>
        <PageHeader
            title="Daftar Ujian"
            :subtitle="state.meta ? `${state.meta.total} ujian untuk Anda` : ''"
            :breadcrumbs="[{ label: 'Dashboard', to: '/student' }, { label: 'Daftar Ujian' }]"
        />

        <div class="toolbar">
            <div class="toolbar__filters">
                <SearchInput v-model="filters.search" placeholder="Cari judul paket soal..." />
                <SingleSelect v-model="filters.status" :options="studentStatusOptions" label-key="label" value-key="value" placeholder="Semua status" :searchable="false" clearable />
                <button v-if="hasFilter()" type="button" class="btn btn--ghost btn--sm" @click="clearFilters">
                    <i class="bi bi-x-circle"></i> Reset filter
                </button>
            </div>
        </div>

        <div v-if="state.loading" class="exam-grid">
            <div v-for="n in 3" :key="n" class="exam-card" style="min-height: 260px">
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
            <EmptyState v-if="!state.rows.length && hasFilter()" icon="search" title="Tidak ada hasil" text="Tidak ada ujian yang cocok dengan pencarian atau filter Anda.">
                <button type="button" class="btn btn--ghost btn--sm" @click="clearFilters">Reset filter</button>
            </EmptyState>

            <EmptyState v-else-if="!state.rows.length" icon="journal-check" title="Belum ada ujian" text="Teacher Anda belum memberikan paket soal. Ujian akan muncul di sini setelah diberikan." />

            <div v-else class="exam-grid">
                <AssignmentCard v-for="item in state.rows" :key="item.id" :item="item" @changed="load" />
            </div>

            <section v-if="state.rows.length" class="panel table-card" style="margin-top: var(--space-4)">
                <Pagination :meta="state.meta" :per-page-options="[6, 12, 24]" @page="filters.page = $event" @per-page="filters.per_page = $event" />
            </section>
        </template>
    </div>
</template>
