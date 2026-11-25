<script setup>
defineProps({
    about: { type: Object, required: true },
});

const tiles = ['journal-check', 'people', 'graph-up-arrow', 'trophy'];
</script>

<template>
    <section id="tentang" class="section">
        <div class="container about">
            <div v-reveal class="about__text">
                <span class="eyebrow">Tentang</span>
                <h2>{{ about.title }}</h2>
                <p>{{ about.text }}</p>
                <RouterLink :to="{ path: '/', hash: '#keunggulan' }" class="btn btn--ghost">
                    Lihat keunggulan <i class="bi bi-arrow-right"></i>
                </RouterLink>
            </div>

            <div v-reveal class="about__visual" aria-hidden="true">
                <div v-for="icon in tiles" :key="icon" class="about__tile">
                    <i :class="`bi bi-${icon}`"></i>
                </div>
            </div>
        </div>
    </section>
</template>
