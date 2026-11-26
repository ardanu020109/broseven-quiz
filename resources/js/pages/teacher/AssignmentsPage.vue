<script setup>
import { onMounted, reactive, ref, watch } from 'vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import DataTable from '@/components/common/DataTable.vue';
import Pagination from '@/components/common/Pagination.vue';
import SearchInput from '@/components/common/SearchInput.vue';
import SingleSelect from '@/components/common/SingleSelect.vue';
import EmptyState from '@/components/common/EmptyState.vue';
import ConfirmDialog from '@/components/common/ConfirmDialog.vue';
import AssignmentFormModal from '@/components/assignments/AssignmentFormModal.vue';
import { assignmentApi } from '@/services/assignmentService';
import { useToast } from '@/composables/useToast';
import { phaseMeta, phaseOptions } from '@/utils/assignmentMeta';
import { formatDateTime } from '@/utils/format';

const toast = useToast();

const columns = [
    { key: 'package', label: 'Paket soal' },
    { key: 'start_at', label: 'Jadwal', sortable: true },
    { key: 'duration_minutes', label: 'Durasi' },
    { key: 'progress', label: 'Progres' },
    { key: 'phase', label: 'Fase' },
    { key: 'actions', label: 'Aksi', class: 'table__actions' },
];

const state = reactive({ rows: [], meta: null, loading: true, error: '' });
const filters = reactive({ search: '', phase: '', page: 1, per_page: 10, sort: 'created_at', dir: 'desc' });

const formOpen = ref(false);
const editing = ref(null);
const deleting = ref(null);
const deleteLoading = ref(false);

let requestId = 0;

async function load() {
    const current = ++requestId;

    state.loading = true;
    state.error = '';

    try {
        const params = {
            page: filters.page,
            per_page: filters.per_page,
            sort: filters.sort,
            dir: filters.dir,
        };

        if (filters.search.trim()) params.search = filters.search.trim();
        if (filters.phase) params.phase = filters.phase;

        const result = await assignmentApi.list(params);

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
            state.error = error.response?.data?.message ?? 'Assignment tidak dapat dimuat.';
        }
    } finally {
        if (current === requestId) {
            state.loading = false;
        }
    }
}

watch(
    () => [filters.search, filters.phase, filters.per_page],
    () => {
        filters.page = 1;
    }
);

watch(() => [filters.search, filters.phase, filters.per_page, filters.page, filters.sort, filters.dir], load);

onMounted(load);

function onSort(key) {
    if (filters.sort === key) {
        filters.dir = filters.dir === 'asc' ? 'desc' : 'asc';
    } else {
        filters.sort = key;
        filters.dir = 'desc';
    }
}

const hasFilter = () => Boolean(filters.search.trim() || filters.phase);

function clearFilters() {
    filters.search = '';
    filters.phase = '';
}

const percent = (row) => (row.counts.total ? Math.round((row.counts.completed / row.counts.total) * 100) : 0);

function openCreate() {
    editing.value = null;
    formOpen.value = true;
}

function openEdit(row) {
    editing.value = row;
    formOpen.value = true;
}

async function confirmDelete() {
    deleteLoading.value = true;

    try {
        const result = await assignmentApi.destroy(deleting.value.id);
        toast.success(result.message);
        deleting.value = null;
        load();
    } catch (error) {
        toast.error(error.response?.data?.errors?.assignment?.[0] ?? error.response?.data?.message ?? 'Gagal menghapus assignment.');
        deleting.value = null;
    } finally {
        deleteLoading.value = false;
    }
}
</script>

<template>
    <div>
        <PageHeader
            title="Assignment"
            :subtitle="state.meta ? `${state.meta.total} assignment` : ''"
            :breadcrumbs="[{ label: 'Dashboard', to: '/teacher' }, { label: 'Assignment' }]"
        >
            <button type="button" class="btn btn--primary btn--sm" @click="openCreate">
                <i class="bi bi-send"></i> Buat Assignment
            </button>
        </PageHeader>

        <div class="toolbar">
            <div class="toolbar__filters">
                <SearchInput v-model="filters.search" placeholder="Cari judul paket soal..." />
                <SingleSelect v-model="filters.phase" :options="phaseOptions" label-key="label" value-key="value" placeholder="Semua fase" :searchable="false" clearable />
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
                <template #cell-package="{ row }">
                    <RouterLink :to="`/teacher/assignments/${row.id}`" class="title-link">{{ row.package?.title ?? '-' }}</RouterLink>
                    <small class="cell-sub">{{ row.counts.total }} student</small>
                </template>

                <template #cell-start_at="{ row }">
                    <div class="schedule-cell">
                        <span>{{ formatDateTime(row.start_at) }}</span>
                        <small>sampai {{ formatDateTime(row.deadline_at) }}</small>
                    </div>
                </template>

                <template #cell-duration_minutes="{ row }">{{ row.duration_minutes }} menit</template>

                <template #cell-progress="{ row }">
                    <div class="progress-mini">
                        <div class="progress__track"><div class="progress__bar" :style="{ '--w': `${percent(row)}%` }"></div></div>
                        <small>
                            {{ row.counts.completed }}/{{ row.counts.total }} selesai
                            <template v-if="row.counts.in_progress"> · {{ row.counts.in_progress }} berlangsung</template>
                            <template v-if="row.counts.expired"> · {{ row.counts.expired }} kedaluwarsa</template>
                        </small>
                    </div>
                </template>

                <template #cell-phase="{ row }">
                    <span class="badge" :class="phaseMeta[row.phase].css">{{ phaseMeta[row.phase].label }}</span>
                </template>

                <template #cell-actions="{ row }">
                    <RouterLink :to="`/teacher/assignments/${row.id}`" class="icon-btn" title="Detail" aria-label="Detail"><i class="bi bi-eye"></i></RouterLink>
                    <button type="button" class="icon-btn" title="Edit jadwal" aria-label="Edit jadwal" @click="openEdit(row)"><i class="bi bi-calendar-event"></i></button>
                    <button type="button" class="icon-btn icon-btn--danger" title="Hapus" aria-label="Hapus" @click="deleting = row"><i class="bi bi-trash"></i></button>
                </template>

                <template #empty>
                    <EmptyState v-if="hasFilter()" icon="search" title="Tidak ada hasil" text="Tidak ada assignment yang cocok dengan pencarian atau filter Anda.">
                        <button type="button" class="btn btn--ghost btn--sm" @click="clearFilters">Reset filter</button>
                    </EmptyState>
                    <EmptyState v-else icon="send" title="Belum ada assignment" text="Berikan paket soal yang sudah aktif kepada satu atau beberapa student sekaligus.">
                        <button type="button" class="btn btn--primary btn--sm" @click="openCreate"><i class="bi bi-send"></i> Buat Assignment</button>
                    </EmptyState>
                </template>
            </DataTable>

            <Pagination :meta="state.meta" @page="filters.page = $event" @per-page="filters.per_page = $event" />
        </section>

        <AssignmentFormModal v-model="formOpen" :assignment="editing" @saved="load" />

        <ConfirmDialog
            :model-value="deleting !== null"
            title="Hapus assignment?"
            :message="deleting ? `Assignment &quot;${deleting.package?.title}&quot; beserta ${deleting.counts.total} student di dalamnya akan dihapus. Assignment yang sudah dikerjakan tidak dapat dihapus.` : ''"
            confirm-text="Ya, hapus"
            danger
            :loading="deleteLoading"
            @update:model-value="deleting = null"
            @confirm="confirmDelete"
        />
    </div>
</template>
