<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import { onBeforeRouteLeave, useRouter } from 'vue-router';
import ConfirmDialog from '@/components/common/ConfirmDialog.vue';
import ExamQuestion from '@/components/exam/ExamQuestion.vue';
import QuestionNavigator from '@/components/exam/QuestionNavigator.vue';
import { examApi } from '@/services/studentService';
import { useToast } from '@/composables/useToast';
import { formatClock } from '@/utils/examMeta';

const props = defineProps({
    id: { type: Number, required: true },
});

const router = useRouter();
const toast = useToast();

const FLUSH_INTERVAL = 15000;
const ESSAY_DEBOUNCE = 1200;

const phase = ref('loading'); // loading | ready | finished | error
const loadError = ref('');
const finished = reactive({ timedOut: false });
const exam = ref(null);
const answers = reactive({}); // questionId -> { option_id, text }
const current = ref(0);
const clockOffset = ref(0); // selisih jam server - jam browser (ms)
const now = ref(Date.now());
const saveState = ref('saved'); // saved | saving | offline | error
const submitting = ref(false);
const confirmOpen = ref(false);
const autoSubmitting = ref(false);

// Antrean jawaban yang belum terkirim (questionId -> payload).
const pending = new Map();

let submitted = false;
let flushing = false;
let flushTimer = null;
let retryTimer = null;
let tickTimer = null;
let periodicTimer = null;
let lastSubmitAttempt = 0;

// ---------- Waktu (berdasarkan jam server) ----------
const expiresAt = computed(() => (exam.value ? Date.parse(exam.value.expires_at) : 0));
const remaining = computed(() => Math.max(0, Math.ceil((expiresAt.value - (now.value + clockOffset.value)) / 1000)));
const clock = computed(() => formatClock(remaining.value));
const timerClass = computed(() => (remaining.value <= 60 ? 'is-danger' : remaining.value <= 300 ? 'is-warn' : ''));

// ---------- Soal ----------
const questions = computed(() => exam.value?.questions ?? []);
const currentQuestion = computed(() => questions.value[current.value] ?? null);
const isLast = computed(() => current.value === questions.value.length - 1);

function isAnswered(question) {
    const answer = answers[question.id];

    if (!answer) {
        return false;
    }

    return question.type === 'multiple_choice' ? answer.option_id !== null : (answer.text ?? '').trim() !== '';
}

const flags = computed(() => questions.value.map((question) => isAnswered(question)));
const answeredCount = computed(() => flags.value.filter(Boolean).length);
const unansweredNumbers = computed(() => flags.value.map((done, index) => (done ? null : index + 1)).filter(Boolean));

const saveLabel = computed(
    () =>
        ({
            saved: 'Tersimpan',
            saving: 'Menyimpan...',
            offline: 'Offline, menunggu koneksi',
            error: 'Gagal menyimpan, mencoba lagi',
        })[saveState.value]
);

const saveIcon = computed(
    () =>
        ({
            saved: 'bi-cloud-check',
            saving: 'bi-arrow-repeat',
            offline: 'bi-wifi-off',
            error: 'bi-exclamation-triangle',
        })[saveState.value]
);

const confirmMessage = computed(() => {
    const base = unansweredNumbers.value.length
        ? `Masih ada ${unansweredNumbers.value.length} soal belum dijawab (nomor ${unansweredNumbers.value.slice(0, 12).join(', ')}${unansweredNumbers.value.length > 12 ? ', ...' : ''}).`
        : 'Semua soal sudah dijawab.';

    return `${base} Setelah dikumpulkan, jawaban tidak dapat diubah lagi.`;
});

// ---------- Penyimpanan lokal cadangan ----------
const storageKey = () => `exam_pending_${props.id}`;

function persistPending() {
    try {
        if (pending.size) {
            window.localStorage.setItem(storageKey(), JSON.stringify([...pending.values()]));
        } else {
            window.localStorage.removeItem(storageKey());
        }
    } catch {
        // penyimpanan tidak tersedia: abaikan
    }
}

function restorePending() {
    try {
        const raw = window.localStorage.getItem(storageKey());

        if (!raw) {
            return;
        }

        JSON.parse(raw).forEach((item) => {
            if (answers[item.question_id]) {
                answers[item.question_id] = { option_id: item.option_id ?? null, text: item.answer_text ?? '' };
                pending.set(item.question_id, item);
            }
        });
    } catch {
        // data lokal rusak: abaikan
    }
}

// ---------- Memuat ujian ----------
async function load() {
    phase.value = 'loading';
    loadError.value = '';

    try {
        const data = await examApi.show(props.id);

        clockOffset.value = Date.parse(data.server_now) - Date.now();
        exam.value = data;

        data.questions.forEach((question) => {
            answers[question.id] = { option_id: null, text: '' };
        });

        data.answers.forEach((item) => {
            answers[item.question_id] = { option_id: item.option_id ?? null, text: item.answer_text ?? '' };
        });

        restorePending();

        now.value = Date.now();
        phase.value = 'ready';
        startTimers();

        if (pending.size) {
            saveState.value = 'saving';
            flushSoon(500);
        }
    } catch (error) {
        const code = error.response?.data?.code;

        if (code === 'finished' || code === 'expired') {
            finish({ timedOut: code === 'expired' });
            return;
        }

        if (code === 'not_started') {
            toast.error(error.response.data.message);
            router.replace('/student/assignments');
            return;
        }

        loadError.value =
            error.response?.status === 404
                ? 'Ujian tidak ditemukan.'
                : error.response?.data?.message ?? 'Ujian tidak dapat dimuat. Periksa koneksi internet Anda.';
        phase.value = 'error';
    }
}

// ---------- Autosave ----------
function queueAnswer(questionId) {
    const answer = answers[questionId];

    pending.set(questionId, {
        question_id: questionId,
        option_id: answer.option_id ?? null,
        answer_text: answer.text ?? '',
    });

    persistPending();
    saveState.value = 'saving';
}

function flushSoon(delay) {
    clearTimeout(flushTimer);
    flushTimer = setTimeout(flush, delay);
}

function scheduleRetry(delay) {
    clearTimeout(retryTimer);
    retryTimer = setTimeout(flush, delay);
}

async function flush() {
    if (flushing || submitted || submitting.value || pending.size === 0) {
        return;
    }

    flushing = true;

    const batch = [...pending.values()];
    const snapshots = new Map(batch.map((item) => [item.question_id, JSON.stringify(item)]));

    try {
        await examApi.saveAnswers(props.id, batch);

        // Hapus dari antrean hanya jika isinya belum berubah selama pengiriman.
        snapshots.forEach((snapshot, questionId) => {
            const latest = pending.get(questionId);

            if (latest && JSON.stringify(latest) === snapshot) {
                pending.delete(questionId);
            }
        });

        persistPending();
        saveState.value = pending.size ? 'saving' : 'saved';

        if (pending.size) {
            flushSoon(300);
        }
    } catch (error) {
        handleSaveError(error, snapshots);
    } finally {
        flushing = false;
    }
}

function handleSaveError(error, snapshots) {
    const code = error.response?.data?.code;

    if (code === 'finished' || code === 'expired' || code === 'already_submitted') {
        finish({ timedOut: code === 'expired' });
        return;
    }

    if (!error.response) {
        saveState.value = 'offline';
        scheduleRetry(5000);
        return;
    }

    if (error.response.status === 422) {
        // Kiriman ditolak server: buang agar tidak mengulang tanpa akhir.
        snapshots.forEach((snapshot, questionId) => {
            if (JSON.stringify(pending.get(questionId)) === snapshot) {
                pending.delete(questionId);
            }
        });

        persistPending();
        saveState.value = 'error';
        toast.error('Sebagian jawaban ditolak server. Muat ulang halaman ujian.');
        return;
    }

    saveState.value = 'error';
    scheduleRetry(error.response.status === 429 ? 10000 : 8000);
}

function onSelect(question, optionId) {
    answers[question.id].option_id = optionId;
    queueAnswer(question.id);
    flushSoon(0);
}

function onText(question, text) {
    answers[question.id].text = text;
    queueAnswer(question.id);
    flushSoon(ESSAY_DEBOUNCE);
}

// ---------- Navigasi ----------
function go(index) {
    if (index >= 0 && index < questions.value.length) {
        current.value = index;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
}

function next() {
    if (isLast.value) {
        confirmOpen.value = true;
    } else {
        go(current.value + 1);
    }
}

// ---------- Submit ----------
async function submit(auto = false) {
    if (submitting.value || submitted) {
        return;
    }

    lastSubmitAttempt = Date.now();
    submitting.value = true;
    confirmOpen.value = false;
    autoSubmitting.value = auto;
    clearTimeout(flushTimer);
    clearTimeout(retryTimer);

    try {
        const result = await examApi.submit(props.id, [...pending.values()]);

        finish({ timedOut: auto || result?.data?.reason !== 'manual' });
    } catch (error) {
        const code = error.response?.data?.code;

        if (code === 'already_submitted' || code === 'finished' || code === 'expired') {
            finish({ timedOut: code === 'expired' });
            return;
        }

        submitting.value = false;

        if (!auto) {
            toast.error(
                error.response
                    ? error.response.data?.message ?? 'Gagal mengumpulkan ujian. Coba lagi.'
                    : 'Koneksi terputus. Jawaban belum terkirim, silakan coba lagi.'
            );
        }
        // Mode otomatis: percobaan ulang dilakukan oleh timer berikutnya.
    }
}

function finish({ timedOut = false } = {}) {
    submitted = true;
    submitting.value = false;
    autoSubmitting.value = false;
    pending.clear();
    persistPending();
    stopTimers();
    finished.timedOut = timedOut;
    phase.value = 'finished';
}

// ---------- Timer dan peristiwa ----------
function tick() {
    now.value = Date.now();

    if (
        phase.value === 'ready' &&
        remaining.value <= 0 &&
        !submitting.value &&
        !submitted &&
        Date.now() - lastSubmitAttempt > 3000
    ) {
        submit(true);
    }
}

function onOnline() {
    if (pending.size) {
        flush();
    }
}

function onVisible() {
    if (document.visibilityState === 'visible') {
        tick();
        onOnline();
    }
}

function onBeforeUnload(event) {
    if (phase.value === 'ready' && !submitted) {
        event.preventDefault();
        event.returnValue = '';
    }
}

function startTimers() {
    stopTimers();

    tickTimer = setInterval(tick, 1000);
    periodicTimer = setInterval(() => {
        if (pending.size) {
            flush();
        }
    }, FLUSH_INTERVAL);

    window.addEventListener('online', onOnline);
    window.addEventListener('beforeunload', onBeforeUnload);
    document.addEventListener('visibilitychange', onVisible);
}

function stopTimers() {
    clearInterval(tickTimer);
    clearInterval(periodicTimer);
    clearTimeout(flushTimer);
    clearTimeout(retryTimer);

    window.removeEventListener('online', onOnline);
    window.removeEventListener('beforeunload', onBeforeUnload);
    document.removeEventListener('visibilitychange', onVisible);
}

onBeforeRouteLeave(() => {
    if (phase.value === 'ready' && !submitted) {
        return window.confirm('Ujian sedang berlangsung dan waktu tetap berjalan. Yakin meninggalkan halaman ini?');
    }

    return true;
});

onMounted(load);
onBeforeUnmount(stopTimers);
</script>

<template>
    <!-- Memuat -->
    <div v-if="phase === 'loading'" class="exam-state" role="status">
        <div class="exam-state__card">
            <span class="spinner" style="width: 40px; height: 40px; color: var(--color-primary)"></span>
            <p class="muted">Menyiapkan ujian...</p>
        </div>
    </div>

    <!-- Galat -->
    <div v-else-if="phase === 'error'" class="exam-state" role="alert">
        <div class="exam-state__card">
            <span class="exam-state__icon exam-state__icon--warn"><i class="bi bi-exclamation-triangle"></i></span>
            <h2>Ujian tidak dapat dimuat</h2>
            <p class="muted">{{ loadError }}</p>
            <button type="button" class="btn btn--primary" @click="load"><i class="bi bi-arrow-clockwise"></i> Coba lagi</button>
            <RouterLink to="/student/assignments" class="btn btn--ghost">Kembali ke daftar ujian</RouterLink>
        </div>
    </div>

    <!-- Selesai -->
    <div v-else-if="phase === 'finished'" class="exam-state">
        <div class="exam-state__card">
            <span class="exam-state__icon" :class="{ 'exam-state__icon--warn': finished.timedOut }">
                <i :class="finished.timedOut ? 'bi bi-alarm' : 'bi bi-check2-circle'"></i>
            </span>
            <h2>{{ finished.timedOut ? 'Waktu ujian habis' : 'Ujian berhasil dikumpulkan' }}</h2>
            <p class="muted">
                {{ finished.timedOut
                    ? 'Jawaban yang sudah tersimpan telah dikumpulkan otomatis.'
                    : 'Terima kasih! Jawaban Anda sudah tersimpan dan tidak dapat diubah lagi.' }}
                Nilai Anda dapat langsung dilihat di menu Riwayat dan Hasil.
            </p>
            <RouterLink to="/student/results" class="btn btn--primary btn--lg"><i class="bi bi-clipboard-data"></i> Lihat Hasil</RouterLink>
            <RouterLink to="/student/assignments" class="btn btn--ghost"><i class="bi bi-journal-check"></i> Kembali ke Daftar Ujian</RouterLink>
        </div>
    </div>

    <!-- Ujian -->
    <div v-else-if="exam" class="exam">
        <header class="exam__bar">
            <div class="exam__title">
                <strong>{{ exam.title }}</strong>
                <span class="exam__save" :class="`is-${saveState}`" role="status">
                    <i class="bi" :class="saveIcon"></i> {{ saveLabel }}
                </span>
            </div>

            <div class="exam__timer" :class="timerClass" role="timer" aria-label="Sisa waktu ujian">
                <i class="bi bi-stopwatch"></i> {{ clock }}
            </div>

            <button type="button" class="btn btn--secondary btn--sm" :disabled="submitting" @click="confirmOpen = true">
                <i class="bi bi-send-check"></i> Selesai
            </button>
        </header>

        <div v-if="saveState === 'offline'" class="exam__banner" role="alert">
            <i class="bi bi-wifi-off"></i>
            Koneksi terputus. Jawaban Anda disimpan sementara di perangkat dan dikirim otomatis saat tersambung kembali. Waktu ujian tetap berjalan.
        </div>

        <div class="exam__body">
            <main>
                <ExamQuestion
                    v-if="currentQuestion"
                    :key="currentQuestion.id"
                    :question="currentQuestion"
                    :number="current + 1"
                    :total="questions.length"
                    :answer="answers[currentQuestion.id]"
                    @select="onSelect(currentQuestion, $event)"
                    @text="onText(currentQuestion, $event)"
                />

                <div class="exam__actions">
                    <button type="button" class="btn btn--ghost" :disabled="current === 0" @click="go(current - 1)">
                        <i class="bi bi-arrow-left"></i> Sebelumnya
                    </button>
                    <button type="button" class="btn" :class="isLast ? 'btn--secondary' : 'btn--primary'" @click="next">
                        {{ isLast ? 'Selesai Ujian' : 'Berikutnya' }}
                        <i :class="isLast ? 'bi bi-send-check' : 'bi bi-arrow-right'"></i>
                    </button>
                </div>
            </main>

            <aside class="panel exam__side" aria-label="Navigasi soal">
                <h3 class="panel__title">Navigasi soal</h3>
                <p class="panel__lead" style="margin-bottom: 0">{{ answeredCount }} dari {{ questions.length }} soal terjawab</p>
                <QuestionNavigator :flags="flags" :current="current" @go="go" />
            </aside>
        </div>

        <ConfirmDialog
            v-model="confirmOpen"
            title="Kumpulkan ujian?"
            :message="confirmMessage"
            confirm-text="Ya, kumpulkan"
            cancel-text="Kembali mengerjakan"
            :loading="submitting"
            @confirm="submit(false)"
        />

        <div v-if="autoSubmitting" class="exam-overlay" role="alert">
            <div class="exam-state__card">
                <span class="exam-state__icon exam-state__icon--warn"><i class="bi bi-alarm"></i></span>
                <h2>Waktu habis</h2>
                <p class="muted">Jawaban Anda sedang dikumpulkan. Jangan tutup halaman ini.</p>
                <span class="spinner" style="color: var(--color-primary)"></span>
            </div>
        </div>
    </div>
</template>
