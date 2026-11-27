<script setup>
const props = defineProps({
    question: { type: Object, required: true },
    number: { type: Number, required: true },
    total: { type: Number, required: true },
    answer: { type: Object, required: true }, // { option_id, text }
});

const emit = defineEmits(['select', 'text']);

const letter = (index) => String.fromCharCode(65 + index);
const MAX = 5000;
</script>

<template>
    <article class="exam-question">
        <header class="exam-question__head">
            <span class="badge">Soal {{ number }} dari {{ total }}</span>
            <span class="badge badge--muted">{{ question.type === 'essay' ? 'Essay' : 'Pilihan ganda' }}</span>
        </header>

        <p class="exam-question__body">{{ question.body }}</p>
        <img v-if="question.image_url" class="exam-question__image" :src="question.image_url" alt="Gambar soal" />

        <div v-if="question.type === 'multiple_choice'" class="exam-options" role="radiogroup" :aria-label="`Pilihan jawaban soal ${number}`">
            <label v-for="(option, index) in question.options" :key="option.id" class="exam-option" :class="{ 'is-selected': answer.option_id === option.id }">
                <input type="radio" :name="`q-${question.id}`" :checked="answer.option_id === option.id" @change="emit('select', option.id)" />
                <span class="option-list__letter">{{ letter(index) }}</span>
                <span>{{ option.body }}</span>
            </label>

            <div v-if="answer.option_id !== null">
                <button type="button" class="btn btn--ghost btn--sm" @click="emit('select', null)">
                    <i class="bi bi-x-circle"></i> Hapus jawaban
                </button>
            </div>
        </div>

        <div v-else class="exam-essay">
            <textarea
                class="form-control"
                :value="answer.text"
                :maxlength="MAX"
                placeholder="Tulis jawaban Anda di sini..."
                :aria-label="`Jawaban essay soal ${number}`"
                @input="emit('text', $event.target.value)"
            ></textarea>
            <p class="exam-essay__count">{{ (answer.text ?? '').length }} / {{ MAX }} karakter</p>
        </div>
    </article>
</template>
