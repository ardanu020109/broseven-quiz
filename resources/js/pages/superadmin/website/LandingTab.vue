<script setup>
import FormField from '@/components/common/FormField.vue';
import ImageUploadField from '@/components/common/ImageUploadField.vue';

defineProps({
    form: { type: Object, required: true },
    images: { type: Object, required: true },
    errors: { type: Object, default: () => ({}) },
});
</script>

<template>
    <div>
        <section class="panel__section">
            <h2 class="panel__title">Hero</h2>
            <p class="panel__lead">Bagian pertama yang dilihat pengunjung.</p>

            <div class="form-grid">
                <FormField class="is-full" label="Judul hero" for-id="hero_title" required :error="errors.hero_title?.[0]">
                    <input id="hero_title" v-model="form.hero_title" class="form-control" :class="{ 'form-control--error': errors.hero_title }" maxlength="120" />
                </FormField>

                <FormField class="is-full" label="Subjudul hero" for-id="hero_subtitle" required :error="errors.hero_subtitle?.[0]">
                    <textarea id="hero_subtitle" v-model="form.hero_subtitle" class="form-control" maxlength="400" rows="3"></textarea>
                </FormField>

                <ImageUploadField
                    class="is-full"
                    :draft="images.hero_image"
                    label="Gambar hero"
                    hint="Opsional. Jika kosong, ilustrasi bawaan dipakai. PNG, JPG, atau WebP, maksimal 2 MB."
                    :error="errors.hero_image?.[0]"
                />
            </div>
        </section>

        <section class="panel__section">
            <h2 class="panel__title">Tentang</h2>

            <div class="form-grid">
                <FormField class="is-full" label="Judul" for-id="about_title" required :error="errors.about_title?.[0]">
                    <input id="about_title" v-model="form.about_title" class="form-control" maxlength="80" />
                </FormField>

                <FormField class="is-full" label="Teks" for-id="about_text" required hint="Baris baru akan ditampilkan sebagai paragraf." :error="errors.about_text?.[0]">
                    <textarea id="about_text" v-model="form.about_text" class="form-control" maxlength="3000" rows="6"></textarea>
                </FormField>
            </div>
        </section>

        <section class="panel__section">
            <h2 class="panel__title">Ajakan Bertindak (Call to Action)</h2>

            <div class="form-grid">
                <FormField label="Judul" for-id="cta_title" required :error="errors.cta_title?.[0]">
                    <input id="cta_title" v-model="form.cta_title" class="form-control" maxlength="120" />
                </FormField>

                <FormField label="Teks" for-id="cta_text" required :error="errors.cta_text?.[0]">
                    <textarea id="cta_text" v-model="form.cta_text" class="form-control" maxlength="300" rows="3"></textarea>
                </FormField>
            </div>
        </section>

        <section class="panel__section">
            <h2 class="panel__title">Footer</h2>

            <FormField label="Teks footer" for-id="footer_text" hint="Ditampilkan setelah tahun dan nama website." :error="errors.footer_text?.[0]">
                <input id="footer_text" v-model="form.footer_text" class="form-control" maxlength="200" />
            </FormField>
        </section>
    </div>
</template>
