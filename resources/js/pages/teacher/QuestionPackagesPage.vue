<script setup>
import { onMounted, reactive, ref, watch, computed } from 'vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import SearchInput from '@/components/common/SearchInput.vue';
import SingleSelect from '@/components/common/SingleSelect.vue';
import Pagination from '@/components/common/Pagination.vue';
import EmptyState from '@/components/common/EmptyState.vue';
import ConfirmDialog from '@/components/common/ConfirmDialog.vue';
import PackageFormModal from '@/components/questions/PackageFormModal.vue';
import CategoryManagerModal from '@/components/questions/CategoryManagerModal.vue';
import { categoryApi, packageApi } from '@/services/questionService';
import { useToast } from '@/composables/useToast';
import { formatDateTime, formatNumber } from '@/utils/format';

const toast = useToast();

const availability = {
    draft: { label: 'Nonaktif', css: 'badge--muted' },
    scheduled: { label: 'Terjadwal', css: 'badge--warning' },
    open: { label: 'Terbuka', css: 'badge--success' },
    ended: { label: 'Berakhir', css: 'badge--danger' },
};

const sortOptions = [
    { value: 'created_at:desc', label: 'Terbaru' },
    { value: 'created_at:asc', label: 'Terlama' },
    { value: 'title:asc', label: 'Judul A-Z' },
    { value: 'duration_minutes:desc', label: 'Durasi terlama' },
];

const statusOptions = [
    { value: 'active', label: 'Aktif' },
    { value: 'inactive', label: 'Nonaktif' },
];

const state = reactive({ rows: [], meta: null, loading: true, error: '' });
const filters = reactive({ search: '', category_id: '', status: '', sort: 'created_at:desc', page: 1, per_page: 6 });
const categories = ref([]);

const categoryFilterOptions = computed(() => [{ id: 'none', name: 'Tanpa kategori' }, ...categories.value]);

const formOpen = ref(false);
const editing = ref(null);
const categoriesOpen = ref(false);
const deleting = ref(null);
const deleteLoading = ref(false);
const busyId = ref(null);

let requestId = 0;

async function load() {
    const current = ++requestId;

    state.loading = true;
    state.error = '';

    try {
        const [sort, dir] = filters.sort.split(':');
        const params = { page: filters.page, per_page: filters.per_page, sort, dir };

        if (filters.search.trim()) params.search = filters.search.trim();
        if (filters.category_id) params.category_id = filters.category_id;
        if (filters.status) params.status = filters.status;

        const result = await packageApi.list(params);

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

async function loadCategories() {
    try {
        categories.value = await categoryApi.list();
    } catch {
        categories.value = [];
    }
}

watch(
    () => [filters.search, filters.category_id, filters.status, filters.sort, filters.per_page],
    () => {
        filters.page = 1;
    }
);

watch(() => [filters.search, filters.category_id, filters.status, filters.sort, filters.per_page, filters.page], load);

onMounted(() => {
    load();
    loadCategories();
});

const hasFilter = () => Boolean(filters.search.trim() || filters.category_id || filters.status);

function clearFilters() {
    filters.search = '';
    filters.category_id = '';
    filters.status = '';
}

function openCreate() {
    editing.value = null;
    formOpen.value = true;
}

function openEdit(pkg) {
    editing.value = pkg;
    formOpen.value = true;
}

async function toggle(pkg) {
    busyId.value = pkg.id;

    try {
        const result = await packageApi.setStatus(pkg.id, !pkg.is_active);
        toast.success(result.message);
        await load();
    } catch (error) {
        toast.error(error.response?.data?.errors?.is_active?.[0] ?? error.response?.data?.message ?? 'Gagal mengubah status paket.');
    } finally {
        busyId.value = null;
    }
}

async function confirmDelete() {
    deleteLoading.value = true;

    try {
        const result = await packageApi.destroy(deleting.value.id);
        toast.success(result.message);
        deleting.value = null;
        load();
        loadCategories();
    } catch (error) {
        toast.error(error.response?.data?.message ?? 'Gagal menghapus paket soal.');
    } finally {
        deleteLoading.value = false;
    }
}

function onCategoriesChanged() {
    loadCategories();
    load();
}
</script>

<template>
    <div>
        <PageHeader
            title="Paket Soal"
            :subtitle="state.meta ? `${state.meta.total} paket soal` : ''"
            :breadcrumbs="[{ label: 'Dashboard', to: '/teacher' }, { label: 'Paket Soal' }]"
        >
            <button type="button" class="btn btn--primary btn--sm" @click="openCreate">
                <i class="bi bi-plus-lg"></i> Buat Paket Soal
            </button>
        </PageHeader>

        <div class="toolbar">
            <div class="toolbar__filters">
                <SearchInput v-model="filters.search" placeholder="Cari judul paket..." />
                <SingleSelect v-model="filters.category_id" :options="categoryFilterOptions" placeholder="Semua kategori" clearable />
                <SingleSelect v-model="filters.status" :options="statusOptions" label-key="label" value-key="value" placeholder="Semua status" :searchable="false" clearable />
                <SingleSelect v-model="filters.sort" :options="sortOptions" label-key="label" value-key="value" :searchable="false" />
                <button v-if="hasFilter()" type="button" class="btn btn--ghost btn--sm" @click="clearFilters">
                    <i class="bi bi-x-circle"></i> Reset filter
                </button>
            </div>
            <div class="toolbar__actions">
                <button type="button" class="btn btn--ghost btn--sm" @click="categoriesOpen = true">
                    <i class="bi bi-tags"></i> Kelola kategori
                </button>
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
            <EmptyState v-if="!state.rows.length && hasFilter()" icon="search" title="Tidak ada hasil" text="Tidak ada paket soal yang cocok dengan pencarian atau filter Anda.">
                <button type="button" class="btn btn--ghost btn--sm" @click="clearFilters">Reset filter</button>
            </EmptyState>

            <EmptyState v-else-if="!state.rows.length" icon="journal-text" title="Belum ada paket soal" text="Buat paket soal pertama Anda, lalu tambahkan soal pilihan ganda atau essay.">
                <button type="button" class="btn btn--primary btn--sm" @click="openCreate"><i class="bi bi-plus-lg"></i> Buat Paket Soal</button>
            </EmptyState>

            <div v-else class="package-grid">
                <article v-for="pkg in state.rows" :key="pkg.id" class="package-card" :class="{ 'is-inactive': !pkg.is_active }">
                    <div class="package-card__head">
                        <span v-if="pkg.category" class="badge">{{ pkg.category.name }}</span>
                        <span v-else class="badge badge--muted">Tanpa kategori</span>
                        <span class="badge" :class="availability[pkg.availability].css">{{ availability[pkg.availability].label }}</span>
                    </div>

                    <h3 class="package-card__title">
                        <RouterLink :to="`/teacher/question-packages/${pkg.id}`">{{ pkg.title }}</RouterLink>
                    </h3>
                    <p class="package-card__desc">{{ pkg.description || 'Tidak ada deskripsi.' }}</p>

                    <ul class="package-card__meta">
                        <li><i class="bi bi-question-circle"></i>{{ pkg.questions_count }} soal</li>
                        <li><i class="bi bi-clock"></i>{{ pkg.duration_minutes }} menit</li>
                        <li><i class="bi bi-award"></i>KKM {{ pkg.passing_score }}%</li>
                        <li><i class="bi bi-calculator"></i>{{ formatNumber(pkg.total_weight) }} poin</li>
                    </ul>

                    <p v-if="pkg.start_at || pkg.end_at" class="package-card__dates">
                        <i class="bi bi-calendar-event"></i>
                        {{ pkg.start_at ? formatDateTime(pkg.start_at) : 'Kapan saja' }} - {{ pkg.end_at ? formatDateTime(pkg.end_at) : 'Tanpa batas' }}
                    </p>

                    <footer class="package-card__footer">
                        <label class="switch">
                            <input type="checkbox" :checked="pkg.is_active" :disabled="busyId === pkg.id" @click.prevent="toggle(pkg)" />
                            <span class="switch__track"></span>
                            <span>Aktif</span>
                        </label>

                        <div class="package-card__actions">
                            <RouterLink :to="`/teacher/question-packages/${pkg.id}`" class="btn btn--ghost btn--sm">
                                <i class="bi bi-list-check"></i> Kelola soal
                            </RouterLink>
                            <button type="button" class="icon-btn" aria-label="Edit paket" @click="openEdit(pkg)"><i class="bi bi-pencil"></i></button>
                            <button type="button" class="icon-btn icon-btn--danger" aria-label="Hapus paket" @click="deleting = pkg"><i class="bi bi-trash"></i></button>
                        </div>
                    </footer>
                </article>
            </div>

            <section v-if="state.rows.length" class="panel table-card" style="margin-top: var(--space-4)">
                <Pagination :meta="state.meta" :per-page-options="[6, 12, 24]" @page="filters.page = $event" @per-page="filters.per_page = $event" />
            </section>
        </template>

        <PackageFormModal v-model="formOpen" :pkg="editing" :categories="categories" @saved="load" @manage-categories="categoriesOpen = true" />
        <CategoryManagerModal v-model="categoriesOpen" :categories="categories" @changed="onCategoriesChanged" />

        <ConfirmDialog
            :model-value="deleting !== null"
            title="Hapus paket soal?"
            :message="deleting ? `Paket &quot;${deleting.title}&quot; akan dihapus beserta akses ke soal di dalamnya.` : ''"
            confirm-text="Ya, hapus"
            danger
            :loading="deleteLoading"
            @update:model-value="deleting = null"
            @confirm="confirmDelete"
        />
    </div>
</template>
