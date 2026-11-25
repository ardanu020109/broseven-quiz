<script setup>
import { computed } from 'vue';
import ColorField from '@/components/common/ColorField.vue';
import { DEFAULT_COLORS, sanitizeColors, themeStyle } from '@/utils/theme';

const props = defineProps({
    form: { type: Object, required: true },
    errors: { type: Object, default: () => ({}) },
});

const fields = [
    { key: 'color_primary', name: 'primary', label: 'Primary', hint: 'Warna utama: navbar, tombol, dan ikon.' },
    { key: 'color_secondary', name: 'secondary', label: 'Secondary', hint: 'Tombol penting dan penekanan.' },
    { key: 'color_accent', name: 'accent', label: 'Accent', hint: 'Highlight dan elemen pendukung.' },
    { key: 'color_dark', name: 'dark', label: 'Dark', hint: 'Teks dan latar gelap (footer). Pilih warna yang kontras dengan putih.' },
    { key: 'color_extra', name: 'extra', label: 'Tambahan', hint: 'Warna pendukung.' },
];

const style = computed(() =>
    themeStyle({
        primary: props.form.color_primary,
        secondary: props.form.color_secondary,
        accent: props.form.color_accent,
        dark: props.form.color_dark,
        extra: props.form.color_extra,
    })
);

function resetAll() {
    fields.forEach((field) => {
        props.form[field.key] = sanitizeColors({})[field.name];
    });
}
</script>

<template>
    <div>
        <div class="panel__head">
            <div>
                <h2 class="panel__title">Warna Tema</h2>
                <p class="panel__lead">Warna turunan (lebih gelap, lebih lembut, dan garis tepi) dihitung otomatis dari warna dasar.</p>
            </div>
            <button type="button" class="btn btn--ghost btn--sm" @click="resetAll">
                <i class="bi bi-arrow-counterclockwise"></i> Pulihkan semua default
            </button>
        </div>

        <div class="form-grid">
            <div>
                <div class="item-list">
                    <ColorField
                        v-for="field in fields"
                        :key="field.key"
                        v-model="form[field.key]"
                        :id="field.key"
                        :label="field.label"
                        :hint="field.hint"
                        :default-value="DEFAULT_COLORS[field.name]"
                        :error="errors[field.key]?.[0]"
                    />
                </div>
            </div>

            <div>
                <span class="form-label">Contoh tampilan</span>
                <div class="sample theme-scope" :style="style">
                    <span class="eyebrow"><i class="bi bi-stars"></i> Platform Ujian Online</span>
                    <h3>Judul dengan warna dark</h3>
                    <p class="text-muted">Teks pendukung mengikuti turunan warna dark.</p>
                    <div class="sample__row">
                        <button type="button" class="btn btn--primary btn--sm">Primary</button>
                        <button type="button" class="btn btn--secondary btn--sm">Secondary</button>
                        <button type="button" class="btn btn--ghost btn--sm">Ghost</button>
                    </div>
                    <div class="sample__banner">Banner dengan gradien primary</div>
                    <span class="sample__chip">Warna tambahan</span>
                </div>
            </div>
        </div>
    </div>
</template>
