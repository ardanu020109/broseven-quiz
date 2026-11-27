<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import PageHeader from '@/components/layout/PageHeader.vue';
import AnswerReviewCard from '@/components/results/AnswerReviewCard.vue';
import EmptyState from '@/components/common/EmptyState.vue';
import { resultApi } from '@/services/resultService';
import { useToast } from '@/composables/useToast';
import { formatDuration, submitReasonLabel } from '@/utils/examMeta';
import { formatDateTime, formatNumber, initials } from '@/utils/format';

const props = defineProps({
    id: { type: Number, required: true },
});

const router = useRouter();
const toast = useToast();

const data = ref(null);
const loading = ref(true);
const error = ref('');
const busyId = ref(null);
const view = ref('all');

const attempt = computed(() => data.value?.attempt ?? null);
const questions = computed(() => data.value?.questions ?? []);

const views = computed(() => [
    { key: 'all', label: 'Semua', total: questions.value.length },
    { key: 'wrong', label: 'Salah', total: questions.value.filter((q) => q.answered && !q.is_correct).length },
    { key: 'blank', label: 'Belum dijawab', total: questions.value.filter((q) => !q.answered).length },
    { key: 'essay', label: 'Essay', total: questions.value.filter((q) => q.type === 'essay').length },
]);

const visible = computed(() => {
    switch (view.value) {
        case 'wrong':
            return questions.value.filter((q) => q.answered && !q.is_correct);
        case 'blank':
            return questions.value.filter((q) => !q.answered);
        case 'essay':
            return questions.value.filter((q) => q.type === 'essay');
        default:
            return questions.value;
    }
});

async function load() {
    loading.value = true;
    error.value = '';

    try {
        data.value = await resultApi.attempt(props.id);
    } catch (e) {
        error.value =
            e.response?.status === 404
                ? 'Hasil ujian tidak ditemukan.'
                : e.response?.data?.message ?? 'Hasil ujian tidak dapat dimuat.';
    } finally {
        loading.value = false;
    }
}

async function review(question, value) {
    busyId.value = question.id;

    try {
        const result =
            value === null
                ? await resultApi.resetReview(props.id, question.id)
                : await resultApi.review(props.id, question.id, value);

        data.value = result.data;
        toast.success(result.message);
    } catch (e) {
        toast.error(e.response?.data?.errors?.question?.[0] ?? e.response?.data?.message ?? 'Gagal menyimpan penilaian.');
    } finally {
        busyId.value = null;
    }
}

onMounted(load);
watch(() => props.id, load);
</script>

<template>
    <div>
        <PageHeader
            :title="attempt ? `Hasil ${attempt.student.name}` : 'Detail Hasil Ujian'"
            :breadcrumbs="[
                { label: 'Dashboard', to: '/teacher' },
                { label: 'Pemeriksaan', to: '/teacher/results' },
                { label: attempt?.package.title ?? 'Paket', to: attempt ? `/teacher/results/packages/${attempt.package.id}` : undefined },
                { label: 'Detail' },
            ]"
        />

        <div v-if="loading" class="state-block" role="status"><span class="spinner"></span><p>Memuat hasil...</p></div>

        <div v-else-if="error" class="state-block" role="alert">
            <h3>Gagal memuat</h3>
            <p>{{ error }}</p>
            <div class="info-actions">
                <button type="button" class="btn btn--ghost btn--sm" @click="router.push('/teacher/results')">Kembali</button>
                <button type="button" class="btn btn--primary btn--sm" @click="load"><i class="bi bi-arrow-clockwise"></i> Coba lagi</button>
            </div>
        </div>

        <template v-else-if="attempt">
            <section class="panel" style="margin-bottom: var(--space-4)">
                <div class="result-head">
                    <span class="avatar avatar--lg">
                        <img v-if="attempt.student.profile_photo_url" :src="attempt.student.profile_photo_url" :alt="attempt.student.name" />
                        <template v-else>{{ initials(attempt.student.name) }}</template>
                    </span>

                    <div>
                        <h2>{{ attempt.student.name }}</h2>
                        <p class="muted">@{{ attempt.student.username }} · {{ attempt.package.title }}</p>
                        <span class="badge" :class="attempt.passed ? 'badge--success' : 'badge--danger'">
                            {{ attempt.passed ? 'Lulus' : 'Belum lulus' }} (KKM {{ attempt.package.passing_score }}%)
                        </span>
                    </div>

                    <div class="result-head__score">
                        <span class="result-score" :class="{ 'result-score--fail': !attempt.passed }">{{ formatNumber(attempt.percentage) }}%</span>
                        <small class="muted">{{ formatNumber(attempt.total_score) }} dari {{ formatNumber(attempt.max_score) }} poin</small>
                    </div>
                </div>

                <div class="result-grid">
                    <div class="detail-item"><small>Ranking</small><strong>{{ attempt.rank ? `${attempt.rank} dari ${attempt.ranked_total}` : '-' }}</strong></div>
                    <div class="detail-item"><small>Benar / Salah</small><strong>{{ attempt.correct_count }} / {{ attempt.wrong_count }}</strong></div>
                    <div class="detail-item"><small>Belum dijawab</small><strong>{{ attempt.unanswered_count }}</strong></div>
                    <div class="detail-item"><small>Soal essay</small><strong>{{ attempt.essay_count }}</strong></div>
                    <div class="detail-item"><small>Waktu pengerjaan</small><strong>{{ formatDuration(attempt.duration_seconds) }}</strong></div>
                    <div class="detail-item"><small>Dikumpulkan</small><strong>{{ formatDateTime(attempt.submitted_at) }}</strong></div>
                    <div class="detail-item"><small>Cara pengumpulan</small><strong>{{ submitReasonLabel[attempt.submit_reason] ?? '-' }}</strong></div>
                    <div class="detail-item"><small>Dimulai</small><strong>{{ formatDateTime(attempt.started_at) }}</strong></div>
                </div>
            </section>

            <div class="tabs" role="tablist" aria-label="Saring soal">
                <button
                    v-for="item in views"
                    :key="item.key"
                    type="button"
                    role="tab"
                    class="tabs__item"
                    :class="{ 'is-active': view === item.key }"
                    :aria-selected="view === item.key"
                    @click="view = item.key"
                >
                    {{ item.label }} ({{ item.total }})
                </button>
            </div>

            <EmptyState v-if="!visible.length" icon="check2-circle" title="Tidak ada soal" text="Tidak ada soal pada kategori ini." />

            <div v-else class="qresult-list">
                <AnswerReviewCard
                    v-for="question in visible"
                    :key="question.id"
                    :question="question"
                    :busy="busyId === question.id"
                    @review="review(question, $event)"
                />
            </div>
        </template>
    </div>
</template>
