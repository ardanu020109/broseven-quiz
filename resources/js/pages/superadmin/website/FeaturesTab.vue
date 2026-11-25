<script setup>
import FormField from '@/components/common/FormField.vue';
import IconField from '@/components/common/IconField.vue';
import EmptyState from '@/components/common/EmptyState.vue';
import { moveItem } from '@/utils/list';
import { uid } from '@/utils/uid';

const props = defineProps({
    form: { type: Object, required: true },
    errors: { type: Object, default: () => ({}) },
});

const MAX_FEATURES = 12;

function addFeature() {
    if (props.form.features.length < MAX_FEATURES) {
        props.form.features.push({ uid: uid(), icon: 'star', title: '', description: '' });
    }
}
</script>

<template>
    <div>
        <div class="panel__head">
            <div>
                <h2 class="panel__title">Keunggulan Platform</h2>
                <p class="panel__lead">Maksimal {{ MAX_FEATURES }} kartu. Jika kosong, section keunggulan disembunyikan.</p>
            </div>
            <button type="button" class="btn btn--primary btn--sm" :disabled="form.features.length >= MAX_FEATURES" @click="addFeature">
                <i class="bi bi-plus-lg"></i> Tambah keunggulan
            </button>
        </div>

        <p v-if="errors.features" class="form-error">{{ errors.features[0] }}</p>

        <EmptyState
            v-if="!form.features.length"
            icon="stars"
            title="Belum ada keunggulan"
            text="Tambahkan kartu keunggulan untuk ditampilkan di halaman depan."
        />

        <div v-else class="item-list">
            <div v-for="(item, index) in form.features" :key="item.uid" class="item-editor">
                <div class="item-editor__fields">
                    <div class="form-grid">
                        <IconField
                            v-model="item.icon"
                            :id="`feature-icon-${item.uid}`"
                            :error="errors[`features.${index}.icon`]?.[0]"
                        />
                        <FormField label="Judul" :for-id="`feature-title-${item.uid}`" required :error="errors[`features.${index}.title`]?.[0]">
                            <input :id="`feature-title-${item.uid}`" v-model="item.title" class="form-control" :class="{ 'form-control--error': errors[`features.${index}.title`] }" maxlength="80" />
                        </FormField>
                        <FormField class="is-full" label="Deskripsi" :for-id="`feature-desc-${item.uid}`" :error="errors[`features.${index}.description`]?.[0]">
                            <textarea :id="`feature-desc-${item.uid}`" v-model="item.description" class="form-control" maxlength="255" rows="2"></textarea>
                        </FormField>
                    </div>
                </div>

                <div class="item-editor__actions">
                    <button type="button" class="icon-btn" :disabled="index === 0" aria-label="Naikkan" @click="moveItem(form.features, index, -1)">
                        <i class="bi bi-arrow-up"></i>
                    </button>
                    <button type="button" class="icon-btn" :disabled="index === form.features.length - 1" aria-label="Turunkan" @click="moveItem(form.features, index, 1)">
                        <i class="bi bi-arrow-down"></i>
                    </button>
                    <button type="button" class="icon-btn icon-btn--danger" aria-label="Hapus" @click="form.features.splice(index, 1)">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
