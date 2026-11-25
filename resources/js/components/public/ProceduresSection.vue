<script setup>
import SectionHeading from './SectionHeading.vue';

defineProps({
    procedures: { type: Array, default: () => [] },
});
</script>

<template>
    <section v-if="procedures.length" id="prosedur" class="section section--white">
        <div class="container">
            <SectionHeading
                eyebrow="Prosedur Kerja"
                title="Alur Kerja yang Sederhana"
                subtitle="Dari pembuatan akun sampai hasil ujian, semuanya berjalan langkah demi langkah."
            />

            <ol class="steps">
                <li v-for="(step, index) in procedures" :key="step.id" v-reveal class="steps__item">
                    <span class="steps__number">{{ index + 1 }}</span>
                    <i :class="['bi', `bi-${step.icon}`, 'steps__icon']"></i>
                    <h3>{{ step.title }}</h3>
                    <p>{{ step.description }}</p>
                </li>
            </ol>
        </div>
    </section>
</template>
