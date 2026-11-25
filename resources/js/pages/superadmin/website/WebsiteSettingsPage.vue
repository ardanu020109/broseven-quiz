<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import { onBeforeRouteLeave } from 'vue-router';
import PageHeader from '@/components/layout/PageHeader.vue';
import ConfirmDialog from '@/components/common/ConfirmDialog.vue';
import BrandingTab from './BrandingTab.vue';
import LandingTab from './LandingTab.vue';
import VisionMissionTab from './VisionMissionTab.vue';
import FeaturesTab from './FeaturesTab.vue';
import ContactTab from './ContactTab.vue';
import AppearanceTab from './AppearanceTab.vue';
import FaqTab from './FaqTab.vue';
import ProceduresTab from './ProceduresTab.vue';
import LandingPreview from './LandingPreview.vue';
import { getFaqs, getProcedures, getWebsiteSettings, saveWebsiteSettings } from '@/services/websiteService';
import { useImageDraft } from '@/composables/useImageDraft';
import { useSite } from '@/composables/useSite';
import { useToast } from '@/composables/useToast';
import { applySiteTheme } from '@/utils/theme';
import { buildPreviewData, previewColors } from '@/utils/landingPreview';
import { uid } from '@/utils/uid';

const SCALAR_KEYS = [
    'site_name', 'site_tagline', 'site_description',
    'hero_title', 'hero_subtitle',
    'about_title', 'about_text',
    'vision',
    'cta_title', 'cta_text',
    'contact_email', 'contact_whatsapp', 'contact_address',
    'social_instagram', 'social_facebook', 'social_youtube', 'social_tiktok', 'social_x',
    'footer_text',
    'color_primary', 'color_secondary', 'color_accent', 'color_dark', 'color_extra',
];

const IMAGE_KEYS = ['logo', 'favicon', 'hero_image'];

const tabs = [
    { id: 'branding', label: 'Identitas', icon: 'badge-tm', draft: true, keys: ['site_name', 'site_tagline', 'site_description', 'logo', 'favicon'] },
    { id: 'landing', label: 'Konten Halaman', icon: 'window', draft: true, keys: ['hero_title', 'hero_subtitle', 'hero_image', 'about_title', 'about_text', 'cta_title', 'cta_text', 'footer_text'] },
    { id: 'vision', label: 'Visi & Misi', icon: 'eye', draft: true, keys: ['vision', 'mission'] },
    { id: 'features', label: 'Keunggulan', icon: 'stars', draft: true, keys: ['features'] },
    { id: 'contact', label: 'Kontak & Sosial', icon: 'telephone', draft: true, keys: ['contact_email', 'contact_whatsapp', 'contact_address', 'social_instagram', 'social_facebook', 'social_youtube', 'social_tiktok', 'social_x'] },
    { id: 'appearance', label: 'Warna', icon: 'palette', draft: true, keys: ['color_primary', 'color_secondary', 'color_accent', 'color_dark', 'color_extra'] },
    { id: 'faq', label: 'FAQ', icon: 'question-circle', draft: false, keys: [] },
    { id: 'procedures', label: 'Prosedur Kerja', icon: 'list-ol', draft: false, keys: [] },
];

const toast = useToast();
const { load: reloadSite } = useSite();

const loading = ref(true);
const loadError = ref('');
const saving = ref(false);
const errors = ref({});
const activeTab = ref('branding');
const showPreview = ref(false);
const discardOpen = ref(false);
const original = ref('');
const faqs = ref([]);
const procedures = ref([]);

const form = reactive({
    ...Object.fromEntries(SCALAR_KEYS.map((key) => [key, ''])),
    mission: [],
    features: [],
});

const images = reactive({
    logo: useImageDraft(),
    favicon: useImageDraft(),
    hero_image: useImageDraft(),
});

let serverData = null;

const currentTab = computed(() => tabs.find((tab) => tab.id === activeTab.value));
const dirty = computed(() => !loading.value && snapshot() !== original.value);
const previewData = computed(() =>
    buildPreviewData({ form, images, procedures: procedures.value, faqs: faqs.value })
);
const colors = computed(() => previewColors(form));

function snapshot() {
    return JSON.stringify({
        form,
        images: IMAGE_KEYS.map((key) => [
            images[key].file?.name ?? null,
            images[key].file?.size ?? null,
            images[key].removed,
        ]),
    });
}

function fillForm(data) {
    serverData = data;

    SCALAR_KEYS.forEach((key) => {
        form[key] = data[key] ?? '';
    });

    form.mission = (data.mission ?? []).map((text) => ({ uid: uid(), text }));
    form.features = (data.features ?? []).map((item) => ({
        uid: uid(),
        icon: item.icon ?? '',
        title: item.title ?? '',
        description: item.description ?? '',
    }));

    IMAGE_KEYS.forEach((key) => images[key].reset(data[`${key}_url`] ?? null));

    errors.value = {};
    original.value = snapshot();
}

function tabHasError(tab) {
    return Object.keys(errors.value).some((key) =>
        tab.keys.some((prefix) => key === prefix || key.startsWith(`${prefix}.`))
    );
}

function toFormData() {
    const fd = new FormData();

    SCALAR_KEYS.forEach((key) => fd.append(key, form[key] ?? ''));

    form.mission
        .map((item) => item.text.trim())
        .filter(Boolean)
        .forEach((text) => fd.append('mission[]', text));

    form.features.forEach((item, index) => {
        fd.append(`features[${index}][icon]`, item.icon ?? '');
        fd.append(`features[${index}][title]`, item.title ?? '');
        fd.append(`features[${index}][description]`, item.description ?? '');
    });

    IMAGE_KEYS.forEach((key) => {
        if (images[key].file) {
            fd.append(key, images[key].file);
        }

        fd.append(`remove_${key}`, images[key].removed ? '1' : '0');
    });

    return fd;
}

async function loadAll() {
    loading.value = true;
    loadError.value = '';

    try {
        const [settings, faqList, procedureList] = await Promise.all([
            getWebsiteSettings(),
            getFaqs(),
            getProcedures(),
        ]);

        faqs.value = faqList;
        procedures.value = procedureList;
        fillForm(settings);
    } catch (error) {
        loadError.value = error.response?.data?.message ?? 'Pengaturan tidak dapat dimuat.';
    } finally {
        loading.value = false;
    }
}

async function save() {
    if (saving.value) {
        return false;
    }

    saving.value = true;
    errors.value = {};

    try {
        const response = await saveWebsiteSettings(toFormData());

        fillForm(response.data);

        applySiteTheme({
            colors: previewColors(form),
            name: response.data.site_name,
            faviconUrl: response.data.favicon_url,
        });

        await reloadSite(true);
        toast.success(response.message);

        return true;
    } catch (error) {
        if (error.response?.status === 422) {
            errors.value = error.response.data.errors ?? {};
            toast.error('Periksa kembali isian Anda. Ada data yang belum valid.');

            const failedTab = tabs.find((tab) => tabHasError(tab));
            if (failedTab) {
                activeTab.value = failedTab.id;
            }
        } else {
            toast.error(error.response?.data?.message ?? 'Gagal menyimpan pengaturan.');
        }

        return false;
    } finally {
        saving.value = false;
    }
}

async function publishFromPreview() {
    if (await save()) {
        showPreview.value = false;
    } else {
        showPreview.value = false;
    }
}

function discard() {
    fillForm(serverData);
    discardOpen.value = false;
    toast.info('Perubahan dibuang.');
}

function onBeforeUnload(event) {
    if (dirty.value) {
        event.preventDefault();
        event.returnValue = '';
    }
}

onBeforeRouteLeave(() => {
    if (dirty.value) {
        return window.confirm('Ada perubahan yang belum dipublikasikan. Tinggalkan halaman ini?');
    }

    return true;
});

onMounted(() => {
    loadAll();
    window.addEventListener('beforeunload', onBeforeUnload);
});

onBeforeUnmount(() => {
    window.removeEventListener('beforeunload', onBeforeUnload);
});
</script>

<template>
    <div class="website-settings">
        <PageHeader
            title="Pengaturan Website"
            subtitle="Kelola identitas, konten, dan tampilan halaman depan BroSeven! Quiz."
            :breadcrumbs="[{ label: 'Dashboard', to: '/superadmin' }, { label: 'Pengaturan Website' }]"
        />

        <div v-if="loading" class="state-block" role="status">
            <span class="spinner"></span>
            <p>Memuat pengaturan...</p>
        </div>

        <div v-else-if="loadError" class="state-block" role="alert">
            <h3>Gagal memuat</h3>
            <p>{{ loadError }}</p>
            <button type="button" class="btn btn--primary" @click="loadAll">
                <i class="bi bi-arrow-clockwise"></i> Coba lagi
            </button>
        </div>

        <template v-else>
            <div class="tabs" role="tablist" aria-label="Kategori pengaturan">
                <button
                    v-for="tab in tabs"
                    :key="tab.id"
                    type="button"
                    role="tab"
                    class="tabs__item"
                    :class="{ 'is-active': activeTab === tab.id }"
                    :aria-selected="activeTab === tab.id"
                    @click="activeTab = tab.id"
                >
                    <i :class="`bi bi-${tab.icon}`"></i>
                    {{ tab.label }}
                    <span v-if="tabHasError(tab)" class="tabs__dot" title="Ada isian yang perlu diperbaiki"></span>
                </button>
            </div>

            <section class="panel" role="tabpanel">
                <BrandingTab v-if="activeTab === 'branding'" :form="form" :images="images" :errors="errors" />
                <LandingTab v-else-if="activeTab === 'landing'" :form="form" :images="images" :errors="errors" />
                <VisionMissionTab v-else-if="activeTab === 'vision'" :form="form" :errors="errors" />
                <FeaturesTab v-else-if="activeTab === 'features'" :form="form" :errors="errors" />
                <ContactTab v-else-if="activeTab === 'contact'" :form="form" :errors="errors" />
                <AppearanceTab v-else-if="activeTab === 'appearance'" :form="form" :errors="errors" />
                <FaqTab v-else-if="activeTab === 'faq'" v-model="faqs" />
                <ProceduresTab v-else-if="activeTab === 'procedures'" v-model="procedures" />
            </section>

            <div class="settings-bar">
                <span class="settings-bar__status">
                    <template v-if="currentTab?.draft">
                        <span v-if="dirty" class="badge badge--warning">
                            <i class="bi bi-exclamation-circle"></i> Ada perubahan yang belum dipublikasikan
                        </span>
                        <span v-else class="badge"><i class="bi bi-check2-circle"></i> Semua perubahan sudah dipublikasikan</span>
                    </template>
                    <template v-else>
                        Perubahan FAQ dan prosedur kerja langsung dipublikasikan.
                    </template>
                </span>

                <div class="settings-bar__buttons">
                    <button type="button" class="btn btn--ghost btn--sm" @click="showPreview = true">
                        <i class="bi bi-eye"></i> Preview
                    </button>
                    <button
                        v-if="currentTab?.draft"
                        type="button"
                        class="btn btn--ghost btn--sm"
                        :disabled="!dirty || saving"
                        @click="discardOpen = true"
                    >
                        <i class="bi bi-arrow-counterclockwise"></i> Buang perubahan
                    </button>
                    <button
                        v-if="currentTab?.draft"
                        type="button"
                        class="btn btn--primary btn--sm"
                        :disabled="!dirty || saving"
                        @click="save"
                    >
                        <span v-if="saving" class="spinner spinner--sm"></span>
                        <i v-else class="bi bi-cloud-upload"></i>
                        Publikasikan
                    </button>
                </div>
            </div>
        </template>

        <LandingPreview
            v-if="showPreview"
            :data="previewData"
            :colors="colors"
            :saving="saving"
            :dirty="dirty"
            @close="showPreview = false"
            @publish="publishFromPreview"
        />

        <ConfirmDialog
            v-model="discardOpen"
            title="Buang perubahan?"
            message="Semua perubahan yang belum dipublikasikan pada tab pengaturan akan dikembalikan ke kondisi terakhir yang dipublikasikan."
            confirm-text="Ya, buang"
            danger
            @confirm="discard"
        />
    </div>
</template>
