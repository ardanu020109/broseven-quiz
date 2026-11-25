<script setup>
import SectionHeading from './SectionHeading.vue';

defineProps({
    vision: { type: String, default: null },
    mission: { type: Array, default: () => [] },
});
</script>

<template>
    <section v-if="vision || mission.length" id="visi-misi" class="section section--tint">
        <div class="container">
            <SectionHeading
                eyebrow="Arah Kami"
                title="Visi & Misi"
                subtitle="Tujuan yang kami kejar dan langkah nyata untuk mencapainya."
            />

            <div class="vm" :class="{ 'vm--single': !vision || !mission.length }">
                <article v-if="vision" v-reveal class="vm__card vm__card--vision">
                    <h3><span class="vm__icon"><i class="bi bi-eye"></i></span> Visi</h3>
                    <p>{{ vision }}</p>
                </article>

                <article v-if="mission.length" v-reveal class="vm__card vm__card--mission">
                    <h3><span class="vm__icon"><i class="bi bi-flag"></i></span> Misi</h3>
                    <ul class="vm__list">
                        <li v-for="(item, index) in mission" :key="index">
                            <i class="bi bi-check-circle-fill"></i>
                            <span>{{ item }}</span>
                        </li>
                    </ul>
                </article>
            </div>
        </div>
    </section>
</template>
