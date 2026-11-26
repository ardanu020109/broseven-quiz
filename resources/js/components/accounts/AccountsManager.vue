<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import PageHeader from '@/components/layout/PageHeader.vue';
import DataTable from '@/components/common/DataTable.vue';
import Pagination from '@/components/common/Pagination.vue';
import SearchInput from '@/components/common/SearchInput.vue';
import SingleSelect from '@/components/common/SingleSelect.vue';
import ConfirmDialog from '@/components/common/ConfirmDialog.vue';
import EmptyState from '@/components/common/EmptyState.vue';
import AccountFormModal from './AccountFormModal.vue';
import AccountDetailModal from './AccountDetailModal.vue';
import DeleteAccountModal from './DeleteAccountModal.vue';
import ImportAccountsModal from './ImportAccountsModal.vue';
import CredentialsModal from './CredentialsModal.vue';
import AssignTeacherModal from './AssignTeacherModal.vue';
import { accountApi, getTeacherOptions } from '@/services/accountService';
import { useToast } from '@/composables/useToast';
import { blobErrorMessage, saveBlobResponse } from '@/utils/download';
import { formatDateTime, initials, timeAgo } from '@/utils/format';

const props = defineProps({
    role: { type: String, required: true }, // 'teacher' | 'student'
    scope: { type: String, default: 'superadmin' }, // 'superadmin' | 'teacher'
});

const route = useRoute();
const toast = useToast();

const isStudent = props.role === 'student';
const isTeacherScope = props.scope === 'teacher';
const showTeacherUi = isStudent && !isTeacherScope; // kolom, filter, dan aksi teacher
const canDelete = !isTeacherScope;
const label = isStudent ? 'Student' : 'Teacher';
const homePath = isTeacherScope ? '/teacher' : '/superadmin';
const api = accountApi(isStudent ? 'students' : 'teachers', props.scope);

const actionsColumn = { key: 'actions', label: 'Aksi', class: 'table__actions' };

const columns = !isStudent
    ? [
          { key: 'name', label: 'Teacher', sortable: true },
          { key: 'email', label: 'Email' },
          { key: 'students_count', label: 'Student' },
          { key: 'is_active', label: 'Status', sortable: true },
          { key: 'last_login_at', label: 'Terakhir login', sortable: true },
          actionsColumn,
      ]
    : [
          { key: 'name', label: 'Student', sortable: true },
          showTeacherUi ? { key: 'teacher', label: 'Teacher' } : { key: 'email', label: 'Email' },
          { key: 'is_active', label: 'Status', sortable: true },
          { key: 'last_login_at', label: 'Terakhir login', sortable: true },
          actionsColumn,
      ];

const statusOptions = [
    { value: 'active', label: 'Aktif' },
    { value: 'inactive', label: 'Nonaktif' },
];

const state = reactive({ rows: [], meta: null, loading: true, error: '' });

const filters = reactive({
    search: '',
    status: '',
    teacher_id: showTeacherUi ? String(route.query.teacher_id ?? '') : '',
    page: 1,
    per_page: 10,
    sort: 'created_at',
    dir: 'desc',
});

const teachers = ref([]);
const teacherFilterOptions = computed(() => [
    { id: 'none', name: 'Belum ditetapkan' },
    ...teachers.value.map((teacher) => ({ id: String(teacher.id), name: teacher.name, username: teacher.username })),
]);

const formOpen = ref(false);
const editing = ref(null);
const detailOpen = ref(false);
const detailId = ref(null);
const deleting = ref(null);
const deleteOpen = ref(false);
const importOpen = ref(false);
const assignOpen = ref(false);
const assigning = ref(null);
const credentials = ref(null);
const statusTarget = ref(null);
const statusLoading = ref(false);
const resetTarget = ref(null);
const resetLoading = ref(false);
const exporting = ref(false);

let requestId = 0;

function buildParams(withPaging) {
    const params = { sort: filters.sort, dir: filters.dir };

    if (withPaging) {
        params.page = filters.page;
        params.per_page = filters.per_page;
    }

    if (filters.search.trim()) params.search = filters.search.trim();
    if (filters.status) params.status = filters.status;
    if (showTeacherUi && filters.teacher_id) params.teacher_id = filters.teacher_id;

    return params;
}

async function load() {
    const current = ++requestId;

    state.loading = true;
    state.error = '';

    try {
        const result = await api.list(buildParams(true));

        if (current !== requestId) {
            return;
        }

        state.rows = result.data;
        state.meta = result.meta;

        // Halaman kosong setelah penghapusan: mundur ke halaman terakhir.
        if (result.data.length === 0 && result.meta.current_page > 1) {
            filters.page = result.meta.last_page;
        }
    } catch (error) {
        if (current === requestId) {
            state.error = error.response?.data?.message ?? 'Data tidak dapat dimuat.';
        }
    } finally {
        if (current === requestId) {
            state.loading = false;
        }
    }
}

async function loadTeachers() {
    if (isTeacherScope) {
        return;
    }

    try {
        teachers.value = await getTeacherOptions();
    } catch {
        teachers.value = [];
    }
}

watch(
    () => [filters.search, filters.status, filters.teacher_id, filters.per_page],
    () => {
        filters.page = 1;
    }
);

watch(
    () => [filters.search, filters.status, filters.teacher_id, filters.per_page, filters.page, filters.sort, filters.dir],
    load
);

onMounted(() => {
    load();
    loadTeachers();
});

function onSort(key) {
    if (filters.sort === key) {
        filters.dir = filters.dir === 'asc' ? 'desc' : 'asc';
    } else {
        filters.sort = key;
        filters.dir = 'asc';
    }
}

const hasFilter = () => Boolean(filters.search.trim() || filters.status || filters.teacher_id);

function clearFilters() {
    filters.search = '';
    filters.status = '';
    filters.teacher_id = '';
}

function refresh() {
    load();
    loadTeachers();
}

function openCreate() {
    editing.value = null;
    formOpen.value = true;
}

function openEdit(row) {
    editing.value = row;
    formOpen.value = true;
}

function openDetail(row) {
    detailId.value = row.id;
    detailOpen.value = true;
}

function openDelete(row) {
    deleting.value = row;
    deleteOpen.value = true;
}

function openAssign(row) {
    assigning.value = row;
    assignOpen.value = true;
}

function onSaved(result) {
    if (result.credentials) {
        credentials.value = result.credentials;
    }

    refresh();
}

function onImported(result) {
    credentials.value = result?.credentials ?? null;
    refresh();
}

async function confirmStatus() {
    statusLoading.value = true;

    try {
        const result = await api.setStatus(statusTarget.value.id, !statusTarget.value.is_active);
        toast.success(result.message);
        statusTarget.value = null;
        refresh();
    } catch (error) {
        toast.error(error.response?.data?.message ?? 'Gagal mengubah status akun.');
    } finally {
        statusLoading.value = false;
    }
}

async function confirmReset() {
    resetLoading.value = true;

    try {
        const result = await api.resetPassword(resetTarget.value.id);
        toast.success(result.message);
        credentials.value = result.credentials;
        resetTarget.value = null;
    } catch (error) {
        toast.error(error.response?.data?.message ?? 'Gagal mereset password.');
    } finally {
        resetLoading.value = false;
    }
}

async function exportExcel() {
    exporting.value = true;

    try {
        saveBlobResponse(await api.exportFile(buildParams(false)), `${props.role}.xlsx`);
    } catch (error) {
        toast.error(await blobErrorMessage(error, 'Gagal mengekspor data.'));
    } finally {
        exporting.value = false;
    }
}
</script>

<template>
    <div>
        <PageHeader
            :title="`Manajemen ${label}`"
            :subtitle="state.meta ? `${state.meta.total} akun ${label.toLowerCase()} terdaftar` : ''"
            :breadcrumbs="[{ label: 'Dashboard', to: homePath }, { label: `Manajemen ${label}` }]"
        >
            <button type="button" class="btn btn--primary btn--sm" @click="openCreate">
                <i class="bi bi-plus-lg"></i> Tambah {{ label }}
            </button>
        </PageHeader>

        <div class="toolbar">
            <div class="toolbar__filters">
                <SearchInput v-model="filters.search" placeholder="Cari nama, username, atau email..." />

                <SingleSelect
                    v-model="filters.status"
                    :options="statusOptions"
                    label-key="label"
                    value-key="value"
                    placeholder="Semua status"
                    :searchable="false"
                    clearable
                />

                <SingleSelect
                    v-if="showTeacherUi"
                    v-model="filters.teacher_id"
                    :options="teacherFilterOptions"
                    sub-key="username"
                    placeholder="Semua teacher"
                    clearable
                />

                <button v-if="hasFilter()" type="button" class="btn btn--ghost btn--sm" @click="clearFilters">
                    <i class="bi bi-x-circle"></i> Reset filter
                </button>
            </div>

            <div class="toolbar__actions">
                <button type="button" class="btn btn--ghost btn--sm" @click="importOpen = true">
                    <i class="bi bi-file-earmark-arrow-up"></i> Import Excel
                </button>
                <button type="button" class="btn btn--ghost btn--sm" :disabled="exporting" @click="exportExcel">
                    <span v-if="exporting" class="spinner spinner--sm"></span>
                    <i v-else class="bi bi-file-earmark-arrow-down"></i> Export Excel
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

                <template #cell-email="{ row }">
                    <span :class="{ muted: !row.email }">{{ row.email ?? '-' }}</span>
                </template>

                <template #cell-students_count="{ row }">
                    <span class="badge">{{ row.students_count ?? 0 }}</span>
                </template>

                <template #cell-teacher="{ row }">
                    <template v-if="row.teacher">
                        {{ row.teacher.name }}
                        <small class="cell-sub">@{{ row.teacher.username }}</small>
                    </template>
                    <span v-else class="badge badge--warning">Belum ditetapkan</span>
                </template>

                <template #cell-is_active="{ row }">
                    <span class="badge" :class="row.is_active ? 'badge--success' : 'badge--muted'">
                        {{ row.is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </template>

                <template #cell-last_login_at="{ row }">
                    <span v-if="row.last_login_at" :title="formatDateTime(row.last_login_at)">{{ timeAgo(row.last_login_at) }}</span>
                    <span v-else class="muted">Belum pernah</span>
                </template>

                <template #cell-actions="{ row }">
                    <button type="button" class="icon-btn" title="Detail" aria-label="Detail" @click="openDetail(row)">
                        <i class="bi bi-eye"></i>
                    </button>
                    <button type="button" class="icon-btn" title="Edit" aria-label="Edit" @click="openEdit(row)">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <button v-if="showTeacherUi" type="button" class="icon-btn" title="Tetapkan teacher" aria-label="Tetapkan teacher" @click="openAssign(row)">
                        <i class="bi bi-diagram-2"></i>
                    </button>
                    <button
                        type="button"
                        class="icon-btn"
                        :title="row.is_active ? 'Nonaktifkan' : 'Aktifkan'"
                        :aria-label="row.is_active ? 'Nonaktifkan' : 'Aktifkan'"
                        @click="statusTarget = row"
                    >
                        <i class="bi bi-power"></i>
                    </button>
                    <button type="button" class="icon-btn" title="Reset password" aria-label="Reset password" @click="resetTarget = row">
                        <i class="bi bi-key"></i>
                    </button>
                    <button v-if="canDelete" type="button" class="icon-btn icon-btn--danger" title="Hapus" aria-label="Hapus" @click="openDelete(row)">
                        <i class="bi bi-trash"></i>
                    </button>
                </template>

                <template #empty>
                    <EmptyState
                        v-if="hasFilter()"
                        icon="search"
                        title="Tidak ada hasil"
                        text="Tidak ada akun yang cocok dengan pencarian atau filter Anda."
                    >
                        <button type="button" class="btn btn--ghost btn--sm" @click="clearFilters">Reset filter</button>
                    </EmptyState>
                    <EmptyState
                        v-else
                        :icon="isStudent ? 'mortarboard' : 'person-workspace'"
                        :title="`Belum ada ${label.toLowerCase()}`"
                        text="Tambahkan akun satu per satu atau import sekaligus dari Excel."
                    >
                        <button type="button" class="btn btn--primary btn--sm" @click="openCreate">
                            <i class="bi bi-plus-lg"></i> Tambah {{ label }}
                        </button>
                    </EmptyState>
                </template>
            </DataTable>

            <Pagination :meta="state.meta" @page="filters.page = $event" @per-page="filters.per_page = $event" />
        </section>

        <AccountFormModal v-model="formOpen" :role="role" :scope="scope" :account="editing" :teachers="teachers" @saved="onSaved" />
        <AccountDetailModal v-model="detailOpen" :account-id="detailId" :role="role" :scope="scope" />
        <DeleteAccountModal v-if="canDelete" v-model="deleteOpen" :account="deleting" :role="role" :teachers="teachers" @deleted="refresh" />
        <ImportAccountsModal v-model="importOpen" :role="role" :scope="scope" :teachers="teachers" @imported="onImported" />
        <AssignTeacherModal v-if="showTeacherUi" v-model="assignOpen" :student="assigning" :teachers="teachers" @assigned="refresh" />
        <CredentialsModal :payload="credentials" @close="credentials = null" />

        <ConfirmDialog
            :model-value="statusTarget !== null"
            :title="statusTarget?.is_active ? 'Nonaktifkan akun?' : 'Aktifkan akun?'"
            :message="statusTarget ? (statusTarget.is_active ? `${statusTarget.name} tidak akan dapat login sampai diaktifkan kembali dan sesi loginnya dikeluarkan.` : `${statusTarget.name} akan dapat login kembali.`) : ''"
            :confirm-text="statusTarget?.is_active ? 'Ya, nonaktifkan' : 'Ya, aktifkan'"
            :danger="Boolean(statusTarget?.is_active)"
            :loading="statusLoading"
            @update:model-value="statusTarget = null"
            @confirm="confirmStatus"
        />

        <ConfirmDialog
            :model-value="resetTarget !== null"
            title="Reset password?"
            :message="resetTarget ? `Password ${resetTarget.name} akan diganti dengan password acak baru dan seluruh sesi loginnya dikeluarkan. Kredensial baru hanya ditampilkan satu kali.` : ''"
            confirm-text="Ya, reset"
            danger
            :loading="resetLoading"
            @update:model-value="resetTarget = null"
            @confirm="confirmReset"
        />
    </div>
</template>
