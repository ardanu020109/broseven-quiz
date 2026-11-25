<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { themeStyle } from '@/utils/theme';
import PublicNavbar from '@/components/public/PublicNavbar.vue';
import HeroSection from '@/components/public/HeroSection.vue';
import AboutSection from '@/components/public/AboutSection.vue';
import VisionMissionSection from '@/components/public/VisionMissionSection.vue';
import FeaturesSection from '@/components/public/FeaturesSection.vue';
import ProceduresSection from '@/components/public/ProceduresSection.vue';
import FaqSection from '@/components/public/FaqSection.vue';
import CtaSection from '@/components/public/CtaSection.vue';
import PublicFooter from '@/components/public/PublicFooter.vue';

const props = defineProps({
    data: { type: Object, required: true },
    colors: { type: Object, required: true },
    saving: { type: Boolean, default: false },
    dirty: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'publish']);

const frame = ref(null);
const style = computed(() => themeStyle(props.colors));

// Cegah link keluar dari preview, tetapi tetap scroll untuk link anchor (#faq, dst).
function onFrameClick(event) {
    const anchor = event.target.closest('a');

    if (!anchor) {
        return;
    }

    event.preventDefault();

    const hash = new URL(anchor.href, window.location.origin).hash;

    if (hash && frame.value) {
        frame.value.querySelector(hash)?.scrollIntoView({ behavior: 'smooth' });
    }
}

function onKeydown(event) {
    if (event.key === 'Escape') {
        emit('close');
    }
}

onMounted(() => {
    document.body.style.overflow = 'hidden';
    document.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    document.body.style.overflow = '';
    document.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <Teleport to="body">
        <div class="preview" role="dialog" aria-modal="true" aria-label="Preview halaman publik">
            <div class="preview__bar">
                <div class="preview__label">
                    <span class="badge badge--warning"><i class="bi bi-eye"></i> Mode Preview</span>
                    <small>Perubahan ini belum dipublikasikan.</small>
                </div>

                <div class="preview__buttons">
                    <button type="button" class="btn btn--light btn--sm" @click="emit('close')">
                        <i class="bi bi-x-lg"></i> Tutup preview
                    </button>
                    <button
                        type="button"
                        class="btn btn--secondary btn--sm"
                        :disabled="saving || !dirty"
                        @click="emit('publish')"
                    >
                        <span v-if="saving" class="spinner spinner--sm"></span>
                        <i v-else class="bi bi-cloud-upload"></i>
                        Publikasikan
                    </button>
                </div>
            </div>

            <div class="preview__scroll">
                <div ref="frame" class="preview__frame theme-scope" :style="style" @click.capture="onFrameClick">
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
            </div>
        </div>
    </Teleport>
</template>
