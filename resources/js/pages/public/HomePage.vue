<script setup>
import { nextTick, onMounted } from 'vue';
import { useRoute } from 'vue-router';
import { useSite } from '@/composables/useSite';
import PublicNavbar from '@/components/public/PublicNavbar.vue';
import HeroSection from '@/components/public/HeroSection.vue';
import AboutSection from '@/components/public/AboutSection.vue';
import VisionMissionSection from '@/components/public/VisionMissionSection.vue';
import FeaturesSection from '@/components/public/FeaturesSection.vue';
import ProceduresSection from '@/components/public/ProceduresSection.vue';
import FaqSection from '@/components/public/FaqSection.vue';
import CtaSection from '@/components/public/CtaSection.vue';
import PublicFooter from '@/components/public/PublicFooter.vue';

const route = useRoute();
const { data, loading, error, load } = useSite();

onMounted(async () => {
    // Selalu ambil konten terbaru agar perubahan Superadmin langsung terlihat.
    await load(true);
    await nextTick();

    // Jika URL membawa hash (mis. /#faq), scroll setelah konten tampil.
    if (route.hash) {
        document.getElementById(route.hash.slice(1))?.scrollIntoView({ behavior: 'smooth' });
    }
});
</script>

<template>
    <div v-if="data" class="public">
        <PublicNavbar :site="data.site" />

        <main>
            <HeroSection :hero="data.hero" />
            <AboutSection :about="data.about" />
            <VisionMissionSection :vision="data.vision" :mission="data.mission" />
            <FeaturesSection :features="data.features" />
            <ProceduresSection :procedures="data.procedures" />
            <FaqSection :faqs="data.faqs" />
            <CtaSection :cta="data.cta" />
        </main>

        <PublicFooter
            :site="data.site"
            :contact="data.contact"
            :social="data.social"
            :footer="data.footer"
        />
    </div>

    <div v-else-if="loading" class="public-state" role="status">
        <span class="spinner"></span>
        <p>Memuat halaman...</p>
    </div>

    <div v-else class="public-state" role="alert">
        <h2>Halaman tidak dapat dimuat</h2>
        <p>{{ error }}</p>
        <button type="button" class="btn btn--primary" @click="load(true)">
            <i class="bi bi-arrow-clockwise"></i> Coba lagi
        </button>
    </div>
</template>
