<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import PageHeader from '@/components/layout/PageHeader.vue';
import AnswerReviewCard from '@/components/results/AnswerReviewCard.vue';
import EmptyState from '@/components/common/EmptyState.vue';
import { studentApi } from '@/services/studentService';
import { formatDuration, submitReasonLabel } from '@/utils/examMeta';
import { formatDateTime, formatNumber } from '@/utils/format';

const props = defineProps({
    id: { type: Number, required: true },
});

const router = useRouter();

const result = ref(null);
const loading = ref(true);
const error = ref('');
const view = ref('all');

const questions = computed(() => result.value?.questions ?? []);

const views = computed(() => [
    { key: 'all', label: 'Semua', total: questions.value.length },
    { key: 'correct', label: 'Benar', total: questions.value.filter((q) => q.answered && q.is_correct).length },
    { key: 'wrong', label: 'Salah', total: questions.value.filter((q) => q.answered && !q.is_correct).length },
    { key: 'blank', label: 'Belum dijawab', total: questions.value.filter((q) => !q.answered).length },
]);

const visible = computed(() => {
    switch (view.value) {
        case 'correct':
            return questions.value.filter((q) => q.answered && q.is_correct);
        case 'wrong':
            return questions.value.filter((q) => q.answered && !q.is_correct);
        case 'blank':
            return questions.value.filter((q) => !q.answered);
        default:
            return questions.value;
    }
});

async function load() {
    loading.value = true;
    error.value = '';

    try {
        result.value = await studentApi.result(props.id);
    } catch (e) {
        error.value =
            e.response?.status === 404
                ? 'Hasil ujian tidak ditemukan.'
                : e.response?.data?.message ?? 'Hasil ujian tidak dapat dimuat.';
    } finally {
        loading.value = false;
    }
}

onMounted(load);
watch(() => props.id, load);
</script>

<template>
    <div>
        <PageHeader
            :title="result?.title ?? 'Hasil Ujian'"
            :breadcrumbs="[{ label: 'Dashboard', to: '/student' }, { label: 'Riwayat & Hasil', to: '/student/results' }, { label: result?.title ?? 'Detail' }]"
        />

        <div v-if="loading" class="state-block" role="status"><span class="spinner"></span><p>Memuat hasil...</p></div>

        <div v-else-if="error" class="state-block" role="alert">
            <h3>Gagal memuat</h3>
            <p>{{ error }}</p>
            <div class="info-actions">
                <button type="button" class="btn btn--ghost btn--sm" @click="router.push('/student/results')">Kembali ke riwayat</button>
                <button type="button" class="btn btn--primary btn--sm" @click="load"><i class="bi bi-arrow-clockwise"></i> Coba lagi</button>
            </div>
        </div>

        <template v-else-if="result">
            <section class="panel" style="margin-bottom: var(--space-4)">
                <div class="result-head">
                    <div>
                        <h2>{{ result.title }}</h2>
                        <p class="muted">Teacher: {{ result.teacher_name ?? '-' }} · {{ formatDateTime(result.submitted_at) }}</p>
                        <span class="badge" :class="result.passed ? 'badge--success' : 'badge--danger'">
                            <i :class="result.passed ? 'bi bi-patch-check' : 'bi bi-x-circle'"></i>
                            {{ result.passed ? 'Lulus' : 'Belum lulus' }} (KKM {{ result.passing_score }}%)
                        </span>
                    </div>

                    <div class="result-head__score">
                        <span class="result-score" :class="{ 'result-score--fail': !result.passed }">{{ formatNumber(result.percentage) }}%</span>
                        <small class="muted">{{ formatNumber(result.total_score) }} dari {{ formatNumber(result.max_score) }} poin</small>
                    </div>
                </div>

                <div class="result-grid">
                    <div class="detail-item"><small>Jumlah soal</small><strong>{{ result.question_count }}</strong></div>
                    <div class="detail-item"><small>Jumlah benar</small><strong>{{ result.correct_count }}</strong></div>
                    <div class="detail-item"><small>Jumlah salah</small><strong>{{ result.wrong_count }}</strong></div>
                    <div class="detail-item"><small>Belum dijawab</small><strong>{{ result.unanswered_count }}</strong></div>
                    <div class="detail-item"><small>Nilai akhir</small><strong>{{ formatNumber(result.total_score) }}</strong></div>
                    <div class="detail-item"><small>Persentase</small><strong>{{ formatNumber(result.percentage) }}%</strong></div>
                    <div class="detail-item"><small>Waktu pengerjaan</small><strong>{{ formatDuration(result.duration_seconds) }}</strong></div>
                    <div class="detail-item"><small>Cara pengumpulan</small><strong>{{ submitReasonLabel[result.submit_reason] ?? '-' }}</strong></div>
                </div>
            </section>

            <!-- Detail jawaban: hanya jika teacher mengizinkan -->
            <section v-if="!result.review_allowed" class="panel">
                <EmptyState icon="lock" title="Detail jawaban tidak ditampilkan" text="Teacher Anda belum mengizinkan detail jawaban dan pembahasan untuk ujian ini. Anda hanya dapat melihat ringkasan nilai di atas.">
                    <RouterLink to="/student/results" class="btn btn--ghost btn--sm"><i class="bi bi-arrow-left"></i> Kembali ke riwayat</RouterLink>
                </EmptyState>
            </section>

            <template v-else>
                <h2 class="panel__title" style="margin-bottom: var(--space-3)">Detail jawaban</h2>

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
                    <AnswerReviewCard v-for="question in visible" :key="question.id" :question="question" readonly student-label="Jawaban Anda" />
                </div>
            </template>
        </template>
    </div>
</template>
