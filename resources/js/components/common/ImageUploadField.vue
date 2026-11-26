<script setup>
import { computed, ref, unref, watch } from 'vue';

const props = defineProps({
    // Hasil useImageDraft(): boleh berupa objek reactive maupun objek biasa berisi ref.
    draft: { type: Object, required: true },
    label: { type: String, required: true },
    hint: { type: String, default: '' },
    error: { type: String, default: '' },
    maxMb: { type: Number, default: 2 },
    small: { type: Boolean, default: false },
    pendingText: { type: String, default: 'Gambar baru dipilih. Belum dipublikasikan.' },
    removedText: { type: String, default: 'Gambar akan dihapus saat dipublikasikan.' },
});

const ACCEPT = ['image/png', 'image/jpeg', 'image/webp'];

const input = ref(null);
const localError = ref('');
const broken = ref(false);

// unref: aman untuk nilai biasa maupun ref.
const url = computed(() => unref(props.draft.url) ?? null);
const file = computed(() => unref(props.draft.file) ?? null);
const removed = computed(() => Boolean(unref(props.draft.removed)));

watch(url, () => {
    broken.value = false;
});

function onChange(event) {
    const picked = event.target.files?.[0];
    event.target.value = '';

    if (!picked) {
        return;
    }

    localError.value = '';

    if (!ACCEPT.includes(picked.type)) {
        localError.value = 'Format tidak didukung. Gunakan PNG, JPG, atau WebP.';
        return;
    }

    if (picked.size > props.maxMb * 1024 * 1024) {
        localError.value = `Ukuran file maksimal ${props.maxMb} MB.`;
        return;
    }

    props.draft.select(picked);
}
</script>

<template>
    <div class="image-field">
        <span class="form-label">{{ label }}</span>

        <div class="image-field__preview" :class="{ 'image-field__preview--small': small }">
            <img v-if="url && !broken" :src="url" :alt="label" @error="broken = true" />
            <div v-else class="image-field__placeholder">
                <i class="bi bi-image"></i>
                <span>{{ broken ? 'Gambar tidak dapat dimuat' : 'Belum ada gambar' }}</span>
            </div>
        </div>

        <div class="image-field__actions">
            <button type="button" class="btn btn--ghost btn--sm" @click="input.click()">
                <i class="bi bi-upload"></i> {{ url ? 'Ganti gambar' : 'Pilih gambar' }}
            </button>

            <button v-if="file" type="button" class="btn btn--ghost btn--sm" @click="draft.clear()">
                <i class="bi bi-x-circle"></i> Batalkan pilihan
            </button>
            <button v-else-if="url" type="button" class="btn btn--ghost btn--sm" @click="draft.clear()">
                <i class="bi bi-trash"></i> Hapus
            </button>

            <button v-if="removed" type="button" class="btn btn--ghost btn--sm" @click="draft.undo()">
                <i class="bi bi-arrow-counterclockwise"></i> Batalkan penghapusan
            </button>

            <input ref="input" type="file" accept="image/png,image/jpeg,image/webp" @change="onChange" />
        </div>

        <p v-if="file" class="form-hint">{{ pendingText }}</p>
        <p v-else-if="removed" class="form-hint">{{ removedText }}</p>

        <p v-if="localError || error" class="form-error">{{ localError || error }}</p>
        <p v-else-if="hint" class="form-hint">{{ hint }}</p>
    </div>
</template>
