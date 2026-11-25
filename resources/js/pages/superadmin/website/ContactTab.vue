<script setup>
import FormField from '@/components/common/FormField.vue';

defineProps({
    form: { type: Object, required: true },
    errors: { type: Object, default: () => ({}) },
});

const socials = [
    { key: 'social_instagram', label: 'Instagram', placeholder: 'https://instagram.com/akun' },
    { key: 'social_facebook', label: 'Facebook', placeholder: 'https://facebook.com/halaman' },
    { key: 'social_youtube', label: 'YouTube', placeholder: 'https://youtube.com/@channel' },
    { key: 'social_tiktok', label: 'TikTok', placeholder: 'https://tiktok.com/@akun' },
    { key: 'social_x', label: 'X', placeholder: 'https://x.com/akun' },
];
</script>

<template>
    <div>
        <section class="panel__section">
            <h2 class="panel__title">Informasi Kontak</h2>
            <p class="panel__lead">Tampil di footer. Kolom yang dikosongkan tidak ditampilkan.</p>

            <div class="form-grid">
                <FormField label="Email" for-id="contact_email" :error="errors.contact_email?.[0]">
                    <input id="contact_email" v-model="form.contact_email" type="email" class="form-control" maxlength="120" placeholder="halo@contoh.com" />
                </FormField>

                <FormField label="Nomor WhatsApp" for-id="contact_whatsapp" hint="Format internasional tanpa +, contoh: 6281234567890" :error="errors.contact_whatsapp?.[0]">
                    <input id="contact_whatsapp" v-model="form.contact_whatsapp" class="form-control" maxlength="20" placeholder="6281234567890" />
                </FormField>

                <FormField class="is-full" label="Alamat" for-id="contact_address" :error="errors.contact_address?.[0]">
                    <input id="contact_address" v-model="form.contact_address" class="form-control" maxlength="255" />
                </FormField>
            </div>
        </section>

        <section class="panel__section">
            <h2 class="panel__title">Media Sosial</h2>
            <p class="panel__lead">Gunakan URL lengkap diawali https://. Kosongkan untuk menyembunyikan ikon.</p>

            <div class="form-grid">
                <FormField v-for="item in socials" :key="item.key" :label="item.label" :for-id="item.key" :error="errors[item.key]?.[0]">
                    <input :id="item.key" v-model="form[item.key]" type="url" class="form-control" maxlength="255" :placeholder="item.placeholder" />
                </FormField>
            </div>
        </section>
    </div>
</template>
