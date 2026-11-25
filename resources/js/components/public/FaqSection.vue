<script setup>
import { ref } from 'vue';
import SectionHeading from './SectionHeading.vue';

defineProps({
    faqs: { type: Array, default: () => [] },
});

const openId = ref(null);

function toggle(id) {
    openId.value = openId.value === id ? null : id;
}
</script>

<template>
    <section v-if="faqs.length" id="faq" class="section">
        <div class="container container--narrow">
            <SectionHeading
                eyebrow="FAQ"
                title="Pertanyaan yang Sering Diajukan"
                subtitle="Jawaban singkat untuk hal-hal yang paling sering ditanyakan."
            />

            <div class="faq">
                <div
                    v-for="item in faqs"
                    :key="item.id"
                    class="faq__item"
                    :class="{ 'is-open': openId === item.id }"
                >
                    <h3 class="faq__heading">
                        <button
                            :id="`faq-q-${item.id}`"
                            type="button"
                            class="faq__question"
                            :aria-expanded="openId === item.id"
                            :aria-controls="`faq-a-${item.id}`"
                            @click="toggle(item.id)"
                        >
                            <span>{{ item.question }}</span>
                            <i class="bi bi-chevron-down"></i>
                        </button>
                    </h3>
                    <div
                        :id="`faq-a-${item.id}`"
                        class="faq__answer"
                        role="region"
                        :aria-labelledby="`faq-q-${item.id}`"
                    >
                        <div class="faq__answer-inner">
                            <p>{{ item.answer }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
