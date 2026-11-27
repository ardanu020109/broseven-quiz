<script setup>
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import ConfirmDialog from '@/components/common/ConfirmDialog.vue';
import { studentApi } from '@/services/studentService';
import { useToast } from '@/composables/useToast';
import { studentStatusMeta } from '@/utils/examMeta';
import { formatDateTime } from '@/utils/format';

const props = defineProps({
    item: { type: Object, required: true },
});

const emit = defineEmits(['changed']);

const router = useRouter();
const toast = useToast();

const confirmOpen = ref(false);
const starting = ref(false);

const meta = computed(() => studentStatusMeta[props.item.status]);

function resume() {
    router.push(`/student/exams/${props.item.id}`);
}

async function start() {
    starting.value = true;

    try {
        await studentApi.start(props.item.id);
        confirmOpen.value = false;
        router.push(`/student/exams/${props.item.id}`);
    } catch (error) {
        toast.error(error.response?.data?.message ?? 'Gagal memulai ujian.');
        confirmOpen.value = false;
        emit('changed');
    } finally {
        starting.value = false;
    }
}
</script>

<template>
    <article class="exam-card" :class="`exam-card--${item.status}`">
        <div class="exam-card__head">
            <span class="badge" :class="meta.css">{{ meta.label }}</span>
            <span v-if="item.status === 'assigned' && item.window === 'upcoming'" class="badge badge--warning">Segera dibuka</span>
        </div>

        <h3 class="exam-card__title">{{ item.title }}</h3>
        <p class="exam-card__desc">{{ item.description || 'Tidak ada deskripsi.' }}</p>

        <ul class="exam-card__meta">
            <li><i class="bi bi-person-workspace"></i>{{ item.teacher_name ?? '-' }}</li>
            <li><i class="bi bi-question-circle"></i>{{ item.question_count }} soal</li>
            <li><i class="bi bi-clock"></i>{{ item.duration_minutes }} menit</li>
        </ul>

        <p class="exam-card__dates">
            <i class="bi bi-calendar-event"></i>
            {{ formatDateTime(item.start_at) }} - {{ formatDateTime(item.deadline_at) }}
        </p>

        <footer class="exam-card__footer">
            <template v-if="item.status === 'assigned'">
                <button v-if="item.can_start" type="button" class="btn btn--primary" @click="confirmOpen = true">
                    <i class="bi bi-play-circle"></i> Mulai Ujian
                </button>
                <template v-else>
                    <button type="button" class="btn btn--ghost" disabled><i class="bi bi-lock"></i> Belum dapat dimulai</button>
                    <p class="exam-card__note">{{ item.blocked_reason }}</p>
                </template>
            </template>

            <template v-else-if="item.status === 'in_progress'">
                <button v-if="item.can_resume" type="button" class="btn btn--secondary" @click="resume">
                    <i class="bi bi-arrow-right-circle"></i> Lanjutkan Ujian
                </button>
                <template v-else>
                    <button type="button" class="btn btn--ghost" disabled>Waktu habis</button>
                    <p class="exam-card__note">Jawaban Anda sedang dikumpulkan otomatis. Muat ulang halaman sebentar lagi.</p>
                </template>
                <p v-if="item.attempt" class="exam-card__note">Batas waktu: {{ formatDateTime(item.attempt.expires_at) }}</p>
            </template>

            <template v-else-if="item.status === 'completed'">
                <div v-if="item.result" class="exam-result">
                    <span>Nilai {{ item.result.percentage }}%</span>
                    <span class="badge" :class="item.result.passed ? 'badge--success' : 'badge--danger'">{{ item.result.passed ? 'Lulus' : 'Belum lulus' }}</span>
                </div>
                <p v-else class="exam-card__note"><i class="bi bi-hourglass-split"></i> Jawaban sudah dikumpulkan. Menunggu pemeriksaan.</p>
                <p v-if="item.attempt?.submitted_at" class="exam-card__note">Dikumpulkan: {{ formatDateTime(item.attempt.submitted_at) }}</p>
                <RouterLink v-if="item.attempt?.id" :to="'/student/results/' + item.attempt.id" class="btn btn--ghost btn--sm">
                    <i class="bi bi-eye"></i> Lihat hasil
                </RouterLink>
            </template>

            <template v-else>
                <p class="exam-card__note"><i class="bi bi-alarm"></i> Batas waktu memulai ujian ini sudah lewat.</p>
            </template>
        </footer>

        <ConfirmDialog
            v-model="confirmOpen"
            title="Mulai ujian?"
            :message="`Anda akan memulai &quot;${item.title}&quot;. Waktu ${item.duration_minutes} menit langsung berjalan dan tidak dapat dijeda. Pastikan koneksi internet Anda stabil.`"
            confirm-text="Ya, mulai"
            :loading="starting"
            @confirm="start"
        />
    </article>
</template>
