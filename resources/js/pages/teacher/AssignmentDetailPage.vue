<script setup>
import { onMounted, reactive, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import PageHeader from '@/components/layout/PageHeader.vue';
import StatCard from '@/components/common/StatCard.vue';
import DataTable from '@/components/common/DataTable.vue';
import Pagination from '@/components/common/Pagination.vue';
import SearchInput from '@/components/common/SearchInput.vue';
import SingleSelect from '@/components/common/SingleSelect.vue';
import EmptyState from '@/components/common/EmptyState.vue';
import ConfirmDialog from '@/components/common/ConfirmDialog.vue';
import AssignmentFormModal from '@/components/assignments/AssignmentFormModal.vue';
import AddStudentsModal from '@/components/assignments/AddStudentsModal.vue';
import { assignmentApi } from '@/services/assignmentService';
import { useToast } from '@/composables/useToast';
import { phaseMeta, statusMeta, statusOptions } from '@/utils/assignmentMeta';
import { formatDateTime, initials } from '@/utils/format';

const props = defineProps({
    id: { type: Number, required: true },
});

const router = useRouter();
const toast = useToast();

const columns = [
    { key: 'name', label: 'Student', sortable: true },
    { key: 'status', label: 'Status', sortable: true },
    { key: 'actions', label: 'Aksi', class: 'table__actions' },
];

const assignment = ref(null);
const loading = ref(true);
const error = ref('');

const table = reactive({ rows: [], meta: null, loading: true, error: '' });
const filters = reactive({ search: '', status: '', page: 1, per_page: 10, sort: 'name', dir: 'asc' });

const formOpen = ref(false);
const addOpen = ref(false);
const cancelling = ref(null);
const cancelLoading = ref(false);
const deleteOpen = ref(false);
const deleteLoading = ref(false);

let requestId = 0;

async function loadAssignment() {
    try {
        assignment.value = await assignmentApi.show(props.id);
        error.value = '';
    } catch (e) {
        error.value = e.response?.status === 404 ? 'Assignment tidak ditemukan.' : e.response?.data?.message ?? 'Assignment tidak dapat dimuat.';
    } finally {
        loading.value = false;
    }
}

async function loadStudents() {
    const current = ++requestId;

    table.loading = true;
    table.error = '';

    try {
        const params = { page: filters.page, per_page: filters.per_page, sort: filters.sort, dir: filters.dir };

        if (filters.search.trim()) params.search = filters.search.trim();
        if (filters.status) params.status = filters.status;

        const result = await assignmentApi.students(props.id, params);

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
            table.error = e.response?.data?.message ?? 'Daftar student tidak dapat dimuat.';
        }
    } finally {
        if (current === requestId) {
            table.loading = false;
        }
    }
}

function reloadAll() {
    loadAssignment();
    loadStudents();
}

watch(
    () => [filters.search, filters.status, filters.per_page],
    () => {
        filters.page = 1;
    }
);

watch(() => [filters.search, filters.status, filters.per_page, filters.page, filters.sort, filters.dir], loadStudents);

onMounted(reloadAll);

function onSort(key) {
    if (filters.sort === key) {
        filters.dir = filters.dir === 'asc' ? 'desc' : 'asc';
    } else {
        filters.sort = key;
        filters.dir = 'asc';
    }
}

const hasFilter = () => Boolean(filters.search.trim() || filters.status);

function clearFilters() {
    filters.search = '';
    filters.status = '';
}

async function confirmCancel() {
    cancelLoading.value = true;

    try {
        const result = await assignmentApi.cancelStudent(props.id, cancelling.value.id);
        toast.success(result.message);
        cancelling.value = null;

        if (result.assignment_deleted) {
            router.push('/teacher/assignments');
            return;
        }

        reloadAll();
    } catch (e) {
        toast.error(e.response?.data?.errors?.assignment?.[0] ?? e.response?.data?.message ?? 'Gagal membatalkan assignment.');
        cancelling.value = null;
        reloadAll();
    } finally {
        cancelLoading.value = false;
    }
}

async function confirmDelete() {
    deleteLoading.value = true;

    try {
        const result = await assignmentApi.destroy(props.id);
        toast.success(result.message);
        router.push('/teacher/assignments');
    } catch (e) {
        toast.error(e.response?.data?.errors?.assignment?.[0] ?? e.response?.data?.message ?? 'Gagal menghapus assignment.');
        deleteOpen.value = false;
    } finally {
        deleteLoading.value = false;
    }
}
</script>

<template>
    <div>
        <PageHeader
            :title="assignment?.package?.title ?? 'Detail Assignment'"
            :breadcrumbs="[{ label: 'Dashboard', to: '/teacher' }, { label: 'Assignment', to: '/teacher/assignments' }, { label: assignment?.package?.title ?? 'Detail' }]"
        >
            <div v-if="assignment" class="info-actions">
                <button type="button" class="btn btn--primary btn--sm" @click="addOpen = true"><i class="bi bi-person-plus"></i> Tambah student</button>
                <button type="button" class="btn btn--ghost btn--sm" @click="formOpen = true"><i class="bi bi-calendar-event"></i> Edit jadwal</button>
                <button type="button" class="btn btn--ghost btn--sm" @click="deleteOpen = true"><i class="bi bi-trash"></i> Hapus</button>
            </div>
        </PageHeader>

        <div v-if="loading" class="state-block" role="status"><span class="spinner"></span><p>Memuat assignment...</p></div>

        <div v-else-if="error" class="state-block" role="alert">
            <h3>Gagal memuat</h3>
            <p>{{ error }}</p>
            <div class="info-actions">
                <button type="button" class="btn btn--ghost btn--sm" @click="router.push('/teacher/assignments')">Kembali ke daftar</button>
                <button type="button" class="btn btn--primary btn--sm" @click="reloadAll"><i class="bi bi-arrow-clockwise"></i> Coba lagi</button>
            </div>
        </div>

        <template v-else-if="assignment">
            <div class="stat-grid">
                <StatCard icon="people" label="Total Student" :value="assignment.counts.total" :hint="`${assignment.counts.assigned} belum mulai`" />
                <StatCard icon="hourglass-split" label="Berlangsung" :value="assignment.counts.in_progress" tone="accent" />
                <StatCard icon="check2-square" label="Selesai" :value="assignment.counts.completed" tone="dark" />
                <StatCard icon="alarm" label="Kedaluwarsa" :value="assignment.counts.expired" tone="secondary" />
            </div>

            <section class="panel" style="margin-bottom: var(--space-4)">
                <div class="panel__head">
                    <div>
                        <h2 class="panel__title">Pengaturan assignment</h2>
                        <span class="badge" :class="phaseMeta[assignment.phase].css">{{ phaseMeta[assignment.phase].label }}</span>
                    </div>
                    <RouterLink v-if="assignment.package" :to="`/teacher/question-packages/${assignment.package.id}`" class="btn btn--ghost btn--sm">
                        <i class="bi bi-journal-text"></i> Lihat paket soal
                    </RouterLink>
                </div>

                <div class="info-grid">
                    <div class="detail-item"><small>Mulai</small><strong>{{ formatDateTime(assignment.start_at) }}</strong></div>
                    <div class="detail-item"><small>Deadline</small><strong>{{ formatDateTime(assignment.deadline_at) }}</strong></div>
                    <div class="detail-item"><small>Durasi</small><strong>{{ assignment.duration_minutes }} menit</strong></div>
                    <div class="detail-item"><small>Dibuat</small><strong>{{ formatDateTime(assignment.created_at) }}</strong></div>
                </div>
            </section>

            <div class="toolbar">
                <div class="toolbar__filters">
                    <SearchInput v-model="filters.search" placeholder="Cari nama atau username student..." />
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
                    @retry="loadStudents"
                >
                    <template #cell-name="{ row }">
                        <div class="account-cell">
                            <span class="avatar avatar--sm">
                                <img v-if="row.profile_photo_url" :src="row.profile_photo_url" :alt="row.name" />
                                <template v-else>{{ initials(row.name) }}</template>
                            </span>
                            <div>
                                <strong>{{ row.name }}</strong>
                                <small>@{{ row.username }}</small>
                            </div>
                        </div>
                    </template>

                    <template #cell-status="{ row }">
                        <span class="badge" :class="statusMeta[row.status].css">{{ statusMeta[row.status].label }}</span>
                    </template>

                    <template #cell-actions="{ row }">
                        <button v-if="row.cancellable" type="button" class="icon-btn icon-btn--danger" title="Batalkan assignment" aria-label="Batalkan assignment" @click="cancelling = row">
                            <i class="bi bi-x-circle"></i>
                        </button>
                        <span v-else class="muted" title="Student sudah mulai atau selesai mengerjakan"><i class="bi bi-lock"></i></span>
                    </template>

                    <template #empty>
                        <EmptyState v-if="hasFilter()" icon="search" title="Tidak ada hasil" text="Tidak ada student yang cocok dengan pencarian atau filter Anda.">
                            <button type="button" class="btn btn--ghost btn--sm" @click="clearFilters">Reset filter</button>
                        </EmptyState>
                        <EmptyState v-else icon="people" title="Belum ada student" text="Tambahkan student ke assignment ini.">
                            <button type="button" class="btn btn--primary btn--sm" @click="addOpen = true"><i class="bi bi-person-plus"></i> Tambah student</button>
                        </EmptyState>
                    </template>
                </DataTable>

                <Pagination :meta="table.meta" @page="filters.page = $event" @per-page="filters.per_page = $event" />
            </section>
        </template>

        <AssignmentFormModal v-model="formOpen" :assignment="assignment" @saved="reloadAll" />
        <AddStudentsModal v-model="addOpen" :assignment="assignment" @saved="reloadAll" />

        <ConfirmDialog
            :model-value="cancelling !== null"
            title="Batalkan assignment?"
            :message="cancelling ? `${cancelling.name} tidak akan lagi mendapat paket soal ini. Jika ini student terakhir, assignment ikut dihapus.` : ''"
            confirm-text="Ya, batalkan"
            danger
            :loading="cancelLoading"
            @update:model-value="cancelling = null"
            @confirm="confirmCancel"
        />

        <ConfirmDialog
            v-model="deleteOpen"
            title="Hapus assignment?"
            message="Assignment beserta seluruh student di dalamnya akan dihapus. Assignment yang sudah dikerjakan tidak dapat dihapus."
            confirm-text="Ya, hapus"
            danger
            :loading="deleteLoading"
            @confirm="confirmDelete"
        />
    </div>
</template>
