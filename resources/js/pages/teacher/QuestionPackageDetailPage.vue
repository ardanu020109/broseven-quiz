<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import PageHeader from '@/components/layout/PageHeader.vue';
import StatCard from '@/components/common/StatCard.vue';
import EmptyState from '@/components/common/EmptyState.vue';
import ConfirmDialog from '@/components/common/ConfirmDialog.vue';
import QuestionCard from '@/components/questions/QuestionCard.vue';
import QuestionFormModal from '@/components/questions/QuestionFormModal.vue';
import PackageFormModal from '@/components/questions/PackageFormModal.vue';
import CategoryManagerModal from '@/components/questions/CategoryManagerModal.vue';
import { categoryApi, packageApi, questionApi } from '@/services/questionService';
import { useToast } from '@/composables/useToast';
import { formatDateTime, formatNumber } from '@/utils/format';
import { moveItem } from '@/utils/list';

const props = defineProps({
    id: { type: Number, required: true },
});

const router = useRouter();
const toast = useToast();

const availability = {
    draft: { label: 'Nonaktif', css: 'badge--muted' },
    scheduled: { label: 'Terjadwal', css: 'badge--warning' },
    open: { label: 'Terbuka', css: 'badge--success' },
    ended: { label: 'Berakhir', css: 'badge--danger' },
};

const pkg = ref(null);
const questions = ref([]);
const categories = ref([]);
const loading = ref(true);
const error = ref('');

const questionFormOpen = ref(false);
const editingQuestion = ref(null);
const packageFormOpen = ref(false);
const categoriesOpen = ref(false);
const deleting = ref(null);
const deleteLoading = ref(false);
const statusBusy = ref(false);

const api = computed(() => questionApi(props.id));

async function loadAll() {
    loading.value = true;
    error.value = '';

    try {
        const [info, list, cats] = await Promise.all([packageApi.show(props.id), api.value.list(), categoryApi.list()]);

        pkg.value = info;
        questions.value = list;
        categories.value = cats;
    } catch (e) {
        error.value = e.response?.status === 404 ? 'Paket soal tidak ditemukan.' : e.response?.data?.message ?? 'Paket soal tidak dapat dimuat.';
    } finally {
        loading.value = false;
    }
}

async function reloadQuestions() {
    try {
        const [info, list] = await Promise.all([packageApi.show(props.id), api.value.list()]);

        pkg.value = info;
        questions.value = list;
    } catch (e) {
        toast.error(e.response?.data?.message ?? 'Data tidak dapat dimuat ulang.');
    }
}

onMounted(loadAll);
watch(() => props.id, loadAll);

function openCreateQuestion() {
    if (pkg.value?.locked) {
        toast.error('Soal terkunci karena sudah ada student yang mengerjakan paket ini.');

        return;
    }
    editingQuestion.value = null;
    questionFormOpen.value = true;
}

function openEditQuestion(question) {
    editingQuestion.value = question;
    questionFormOpen.value = true;
}

async function move(index, delta) {
    const previous = [...questions.value];
    const next = [...previous];

    moveItem(next, index, delta);

    if (next.every((item, i) => item === previous[i])) {
        return;
    }

    questions.value = next;

    try {
        await api.value.reorder(next.map((item) => item.id));
    } catch {
        questions.value = previous;
        toast.error('Gagal mengubah urutan soal.');
    }
}

async function confirmDelete() {
    deleteLoading.value = true;

    try {
        const result = await api.value.destroy(deleting.value.id);
        toast.success(result.message);
        deleting.value = null;
        await reloadQuestions();
    } catch (e) {
        toast.error(e.response?.data?.message ?? 'Gagal menghapus soal.');
    } finally {
        deleteLoading.value = false;
    }
}

async function toggleActive() {
    statusBusy.value = true;

    try {
        const result = await packageApi.setStatus(pkg.value.id, !pkg.value.is_active);
        pkg.value = result.data;
        toast.success(result.message);
    } catch (e) {
        toast.error(e.response?.data?.errors?.is_active?.[0] ?? e.response?.data?.message ?? 'Gagal mengubah status paket.');
    } finally {
        statusBusy.value = false;
    }
}

async function reloadCategories() {
    try {
        categories.value = await categoryApi.list();
    } catch {
        categories.value = [];
    }
}

function onPackageSaved(updated) {
    pkg.value = updated;
}
</script>

<template>
    <div>
        <PageHeader
            :title="pkg?.title ?? 'Detail Paket Soal'"
            :breadcrumbs="[{ label: 'Dashboard', to: '/teacher' }, { label: 'Paket Soal', to: '/teacher/question-packages' }, { label: pkg?.title ?? 'Detail' }]"
        >
            <button v-if="pkg" type="button" class="btn btn--ghost btn--sm" @click="packageFormOpen = true">
                <i class="bi bi-pencil"></i> Edit paket
            </button>
        </PageHeader>

        <div v-if="loading" class="state-block" role="status"><span class="spinner"></span><p>Memuat paket soal...</p></div>

        <div v-else-if="error" class="state-block" role="alert">
            <h3>Gagal memuat</h3>
            <p>{{ error }}</p>
            <div class="chip-list">
                <button type="button" class="btn btn--ghost btn--sm" @click="router.push('/teacher/question-packages')">Kembali ke daftar</button>
                <button type="button" class="btn btn--primary btn--sm" @click="loadAll"><i class="bi bi-arrow-clockwise"></i> Coba lagi</button>
            </div>
        </div>

        <template v-else-if="pkg">
            <div class="stat-grid">
                <StatCard icon="question-circle" label="Total Soal" :value="pkg.questions_count" />
                <StatCard icon="ui-radios" label="Pilihan Ganda" :value="pkg.multiple_choice_count" tone="accent" />
                <StatCard icon="text-paragraph" label="Essay" :value="pkg.essay_count" tone="secondary" />
                <StatCard icon="calculator" label="Total Bobot" :value="formatNumber(pkg.total_weight)" tone="dark" />
            </div>

            <section class="panel" style="margin-bottom: var(--space-4)">
                <div class="panel__head">
                    <div>
                        <h2 class="panel__title">Pengaturan ujian</h2>
                        <div class="chip-list">
                            <span class="badge" :class="availability[pkg.availability].css">{{ availability[pkg.availability].label }}</span>
                            <span v-if="pkg.category" class="badge">{{ pkg.category.name }}</span>
                        </div>
                    </div>

                    <label class="switch">
                        <input type="checkbox" :checked="pkg.is_active" :disabled="statusBusy" @click.prevent="toggleActive" />
                        <span class="switch__track"></span>
                        <span>{{ pkg.is_active ? 'Paket aktif' : 'Paket nonaktif' }}</span>
                    </label>
                </div>

                <p v-if="pkg.description" class="muted" style="margin-bottom: var(--space-4)">{{ pkg.description }}</p>

                <div class="detail-grid detail-grid--4">
                    <div class="detail-item"><small>Durasi</small><strong>{{ pkg.duration_minutes }} menit</strong></div>
                    <div class="detail-item"><small>Nilai minimum lulus</small><strong>{{ pkg.passing_score }}%</strong></div>
                    <div class="detail-item"><small>Mulai</small><strong>{{ pkg.start_at ? formatDateTime(pkg.start_at) : 'Kapan saja' }}</strong></div>
                    <div class="detail-item"><small>Berakhir</small><strong>{{ pkg.end_at ? formatDateTime(pkg.end_at) : 'Tanpa batas' }}</strong></div>
                </div>

                <div class="chip-list">
                    <span class="badge" :class="{ 'badge--muted': !pkg.shuffle_questions }"><i class="bi bi-shuffle"></i> Soal {{ pkg.shuffle_questions ? 'diacak' : 'berurutan' }}</span>
                    <span class="badge" :class="{ 'badge--muted': !pkg.shuffle_options }"><i class="bi bi-shuffle"></i> Pilihan {{ pkg.shuffle_options ? 'diacak' : 'berurutan' }}</span>
                    <span class="badge" :class="{ 'badge--muted': !pkg.show_answer_review }"><i class="bi bi-eye"></i> Pembahasan {{ pkg.show_answer_review ? 'ditampilkan' : 'disembunyikan' }}</span>
                </div>
            </section>

            <section class="panel">
                <div class="panel__head">
                    <div>
                        <h2 class="panel__title">Daftar soal</h2>
                        <p v-if="pkg.locked" class="notice" style="margin-bottom: 0"><i class="bi bi-lock-fill"></i><span>Soal terkunci karena sudah ada student yang mengerjakan paket ini.</span></p>
                        <p v-else class="panel__lead" style="margin-bottom: 0">Gunakan panah untuk mengubah urutan soal.</p>
                    </div>
                    <button type="button" class="btn btn--primary btn--sm" @click="openCreateQuestion">
                        <i class="bi bi-plus-lg"></i> Tambah soal
                    </button>
                </div>

                <EmptyState v-if="!questions.length" icon="patch-question" title="Belum ada soal" text="Tambahkan soal pilihan ganda atau essay. Paket baru dapat diaktifkan setelah punya minimal 1 soal.">
                    <button type="button" class="btn btn--primary btn--sm" @click="openCreateQuestion"><i class="bi bi-plus-lg"></i> Tambah soal</button>
                </EmptyState>

                <div v-else class="question-list">
                    <QuestionCard
                        v-for="(question, index) in questions"
                        :key="question.id"
                        :question="question"
                        :index="index"
                        :total="questions.length"
                        :locked="pkg.locked"
                        @edit="openEditQuestion(question)"
                        @delete="deleting = question"
                        @move="move(index, $event)"
                    />
                </div>
            </section>
        </template>

        <QuestionFormModal v-model="questionFormOpen" :package-id="props.id" :question="editingQuestion" @saved="reloadQuestions" />
        <PackageFormModal v-model="packageFormOpen" :pkg="pkg" :categories="categories" @saved="onPackageSaved" @manage-categories="categoriesOpen = true" />
        <CategoryManagerModal v-model="categoriesOpen" :categories="categories" @changed="reloadCategories" />

        <ConfirmDialog
            :model-value="deleting !== null"
            title="Hapus soal?"
            message="Soal ini akan dihapus permanen beserta pilihan jawabannya."
            confirm-text="Ya, hapus"
            danger
            :loading="deleteLoading"
            @update:model-value="deleting = null"
            @confirm="confirmDelete"
        />
    </div>
</template>
