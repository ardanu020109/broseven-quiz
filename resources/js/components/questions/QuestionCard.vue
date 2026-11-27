<script setup>
import { formatNumber } from '@/utils/format';

defineProps({
    question: { type: Object, required: true },
    index: { type: Number, required: true },
    total: { type: Number, required: true },
    locked: { type: Boolean, default: false },
});

defineEmits(['edit', 'delete', 'move']);

const letter = (i) => String.fromCharCode(65 + i);
</script>

<template>
    <article class="question-card">
        <header class="question-card__head">
            <span class="item-card__number">{{ index + 1 }}</span>
            <span class="badge" :class="{ 'badge--warning': question.type === 'essay' }">
                {{ question.type === 'essay' ? 'Essay' : 'Pilihan ganda' }}
            </span>
            <span class="badge badge--muted">Bobot {{ formatNumber(question.weight) }}</span>

            <div v-if="!locked" class="question-card__actions">
                <button type="button" class="icon-btn" :disabled="index === 0" aria-label="Naikkan" @click="$emit('move', -1)">
                    <i class="bi bi-arrow-up"></i>
                </button>
                <button type="button" class="icon-btn" :disabled="index === total - 1" aria-label="Turunkan" @click="$emit('move', 1)">
                    <i class="bi bi-arrow-down"></i>
                </button>
                <button type="button" class="icon-btn" aria-label="Edit soal" @click="$emit('edit')">
                    <i class="bi bi-pencil"></i>
                </button>
                <button type="button" class="icon-btn icon-btn--danger" aria-label="Hapus soal" @click="$emit('delete')">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
            <span v-else class="badge badge--muted question-card__actions"><i class="bi bi-lock-fill"></i> Terkunci</span>
        </header>

        <p class="question-card__body">{{ question.body }}</p>
        <img v-if="question.image_url" class="question-card__image" :src="question.image_url" alt="Gambar soal" loading="lazy" />

        <ol v-if="question.type === 'multiple_choice'" class="option-list">
            <li v-for="(option, i) in question.options" :key="option.id" :class="{ 'is-correct': option.is_correct }">
                <span class="option-list__letter">{{ letter(i) }}</span>
                <span>{{ option.body }}</span>
                <i v-if="option.is_correct" class="bi bi-check-circle-fill option-list__check"></i>
            </li>
        </ol>

        <div v-else class="answer-box">
            <small>Jawaban referensi (kemiripan minimum {{ question.similarity_threshold }}%)</small>
            <p>{{ question.reference_answer }}</p>
        </div>

        <p v-if="question.explanation" class="question-card__explain">
            <i class="bi bi-lightbulb"></i> {{ question.explanation }}
        </p>
    </article>
</template>
