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
        <div class="panel__head">
            <div>
                <h2 class="panel__title">Identitas Website</h2>
                <p class="panel__lead">Nama, logo, dan deskripsi yang tampil di navbar, footer, dan hasil pencarian.</p>
            </div>
        </div>

        <div class="form-grid">
            <FormField label="Nama website" for-id="site_name" required :error="errors.site_name?.[0]">
                <input id="site_name" v-model="form.site_name" class="form-control" :class="{ 'form-control--error': errors.site_name }" maxlength="60" />
            </FormField>

            <FormField label="Tagline" for-id="site_tagline" hint="Teks kecil di atas judul hero. Kosongkan untuk menyembunyikan." :error="errors.site_tagline?.[0]">
                <input id="site_tagline" v-model="form.site_tagline" class="form-control" maxlength="80" />
            </FormField>

            <FormField class="is-full" label="Deskripsi website" for-id="site_description" required :error="errors.site_description?.[0]">
                <textarea id="site_description" v-model="form.site_description" class="form-control" maxlength="300" rows="3"></textarea>
            </FormField>

            <ImageUploadField
                :draft="images.logo"
                label="Logo"
                hint="PNG, JPG, atau WebP, maksimal 2 MB. Jika kosong, ikon bawaan dipakai."
                :error="errors.logo?.[0]"
            />

            <ImageUploadField
                :draft="images.favicon"
                label="Favicon"
                hint="PNG, JPG, atau WebP persegi, maksimal 512 KB (ideal 64x64 px)."
                :error="errors.favicon?.[0]"
                :max-mb="0.5"
                small
            />
        </div>
    </div>
</template>
