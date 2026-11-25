<script setup>
import { ref } from 'vue';

const props = defineProps({
    draft: { type: Object, required: true },
    label: { type: String, required: true },
    hint: { type: String, default: '' },
    error: { type: String, default: '' },
    maxMb: { type: Number, default: 2 },
    small: { type: Boolean, default: false },
});

const ACCEPT = ['image/png', 'image/jpeg', 'image/webp'];

const input = ref(null);
const localError = ref('');

function onChange(event) {
    const file = event.target.files?.[0];
    event.target.value = '';

    if (!file) {
        return;
    }

    localError.value = '';

    if (!ACCEPT.includes(file.type)) {
        localError.value = 'Format tidak didukung. Gunakan PNG, JPG, atau WebP.';
        return;
    }

    if (file.size > props.maxMb * 1024 * 1024) {
        localError.value = `Ukuran file maksimal ${props.maxMb} MB.`;
        return;
    }

    props.draft.select(file);
}
</script>

<template>
    <div class="image-field">
        <span class="form-label">{{ label }}</span>

        <div class="image-field__preview" :class="{ 'image-field__preview--small': small }">
            <img v-if="draft.url" :src="draft.url" :alt="label" />
            <i v-else class="bi bi-image"></i>
        </div>

        <div class="image-field__actions">
            <button type="button" class="btn btn--ghost btn--sm" @click="input.click()">
                <i class="bi bi-upload"></i> {{ draft.url ? 'Ganti gambar' : 'Pilih gambar' }}
            </button>

            <button v-if="draft.file" type="button" class="btn btn--ghost btn--sm" @click="draft.clear()">
                <i class="bi bi-x-circle"></i> Batalkan pilihan
            </button>
            <button v-else-if="draft.url" type="button" class="btn btn--ghost btn--sm" @click="draft.clear()">
                <i class="bi bi-trash"></i> Hapus
            </button>
            <button v-if="draft.removed" type="button" class="btn btn--ghost btn--sm" @click="draft.undo()">
                <i class="bi bi-arrow-counterclockwise"></i> Batalkan penghapusan
            </button>

            <input ref="input" type="file" accept="image/png,image/jpeg,image/webp" @change="onChange" />
        </div>

        <p v-if="draft.file" class="form-hint">Gambar baru dipilih. Belum dipublikasikan.</p>
        <p v-else-if="draft.removed" class="form-hint">Gambar akan dihapus saat dipublikasikan.</p>

        <p v-if="localError || error" class="form-error">{{ localError || error }}</p>
        <p v-else-if="hint" class="form-hint">{{ hint }}</p>
    </div>
</template>
