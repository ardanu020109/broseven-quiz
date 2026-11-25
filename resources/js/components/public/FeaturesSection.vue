<script setup>
import SectionHeading from './SectionHeading.vue';

defineProps({
    features: { type: Array, default: () => [] },
});
</script>

<template>
    <section v-if="features.length" id="keunggulan" class="section">
        <div class="container">
            <SectionHeading
                eyebrow="Keunggulan"
                title="Mengapa Memilih Platform Ini?"
                subtitle="Fitur yang dirancang untuk memudahkan teacher dan student."
            />

            <div class="features">
                <article v-for="(item, index) in features" :key="index" v-reveal class="feature">
                    <div class="feature__icon"><i :class="`bi bi-${item.icon}`"></i></div>
                    <h3>{{ item.title }}</h3>
                    <p>{{ item.description }}</p>
                </article>
            </div>
        </div>
    </section>
</template>
