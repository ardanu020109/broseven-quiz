<script setup>
import { computed } from 'vue';
import { formatNumber } from '@/utils/format';

const props = defineProps({
    question: { type: Object, required: true },
    busy: { type: Boolean, default: false },
    // true = tampilan student: tanpa tombol pemeriksaan manual
    readonly: { type: Boolean, default: false },
    studentLabel: { type: String, default: 'Jawaban student' },
});

const emit = defineEmits(['review']);

const letter = (index) => String.fromCharCode(65 + index);

const isEssay = computed(() => props.question.type === 'essay');

const verdict = computed(() => {
    if (!props.question.answered) {
        return { text: 'Belum dijawab', css: 'badge--muted', card: 'qresult--blank' };
    }

    return props.question.is_correct
        ? { text: 'Benar', css: 'badge--success', card: 'qresult--correct' }
        : { text: 'Salah', css: 'badge--danger', card: 'qresult--wrong' };
});

const similarity = computed(() => Number(props.question.similarity ?? 0));
const threshold = computed(() => Number(props.question.similarity_threshold ?? 80));
const isManual = computed(() => props.question.review_status === 'manual');

function optionClass(option) {
    const chosen = props.question.selected_option_id === option.id;

    return {
        'is-correct': option.is_correct,
        'is-chosen-wrong': chosen && !option.is_correct,
    };
}
</script>

<template>
    <article class="qresult" :class="verdict.card">
        <header class="qresult__head">
            <span class="item-card__number">{{ question.number }}</span>
            <span class="badge" :class="{ 'badge--warning': isEssay }">{{ isEssay ? 'Essay' : 'Pilihan ganda' }}</span>
            <span class="badge" :class="verdict.css">{{ verdict.text }}</span>
            <span v-if="isEssay && isManual" class="badge badge--warning"><i class="bi bi-person-check"></i> Dinilai manual</span>
            <span class="qresult__score">{{ formatNumber(question.score ?? 0) }} / {{ formatNumber(question.weight) }}</span>
        </header>

        <p class="qresult__body">{{ question.body }}</p>
        <img v-if="question.image_url" class="question-card__image" :src="question.image_url" alt="Gambar soal" loading="lazy" />

        <!-- Pilihan ganda -->
        <ol v-if="!isEssay" class="option-list">
            <li v-for="(option, index) in question.options" :key="option.id" :class="optionClass(option)">
                <span class="option-list__letter">{{ letter(index) }}</span>
                <span>{{ option.body }}</span>
                <span v-if="question.selected_option_id === option.id" class="option-tag">{{ studentLabel }}</span>
                <i v-if="option.is_correct" class="bi bi-check-circle-fill option-list__check"></i>
            </li>
        </ol>

        <!-- Essay -->
        <template v-else>
            <div class="answer-compare">
                <div class="answer-box answer-box--student">
                    <small>{{ studentLabel }}</small>
                    <p v-if="question.answered">{{ question.answer_text }}</p>
                    <p v-else class="muted">Tidak dijawab.</p>
                </div>
                <div class="answer-box">
                    <small>Jawaban referensi</small>
                    <p>{{ question.reference_answer }}</p>
                </div>
            </div>

            <div class="similarity">
                <div class="similarity__head">
                    <span>Kemiripan: {{ formatNumber(similarity) }}%</span>
                    <span class="muted">Minimum {{ threshold }}%</span>
                </div>
                <div class="similarity__track" role="img" :aria-label="`Kemiripan ${similarity} persen, minimum ${threshold} persen`">
                    <div class="similarity__fill" :class="similarity >= threshold ? 'is-pass' : 'is-fail'" :style="{ '--w': `${Math.min(100, similarity)}%` }"></div>
                    <span class="similarity__marker" :style="{ '--t': `${threshold}%` }" title="Batas kemiripan minimum"></span>
                </div>
                <p v-if="isManual" class="form-hint" style="margin-top: 6px">Persentase di atas adalah hasil otomatis. Nilai soal ini ditentukan secara manual oleh teacher.</p>
            </div>

            <div v-if="question.answered && !readonly" class="review-actions">
                <strong>Pemeriksaan manual:</strong>
                <button type="button" class="btn btn--ghost btn--sm" :disabled="busy || (isManual && question.is_correct)" @click="emit('review', true)">
                    <i class="bi bi-check-circle"></i> Tandai benar
                </button>
                <button type="button" class="btn btn--ghost btn--sm" :disabled="busy || (isManual && !question.is_correct)" @click="emit('review', false)">
                    <i class="bi bi-x-circle"></i> Tandai salah
                </button>
                <button v-if="isManual" type="button" class="btn btn--ghost btn--sm" :disabled="busy" @click="emit('review', null)">
                    <i class="bi bi-arrow-counterclockwise"></i> Kembalikan ke otomatis
                </button>
                <span v-if="busy" class="spinner spinner--sm"></span>
            </div>
        </template>

        <p v-if="question.explanation" class="question-card__explain">
            <i class="bi bi-lightbulb"></i> {{ question.explanation }}
        </p>
    </article>
</template>
