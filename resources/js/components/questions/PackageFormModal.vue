<script setup>
import { reactive, ref, watch } from 'vue';
import BaseModal from '@/components/common/BaseModal.vue';
import FormField from '@/components/common/FormField.vue';
import SingleSelect from '@/components/common/SingleSelect.vue';
import DateTimeInput from '@/components/common/DateTimeInput.vue';
import { packageApi } from '@/services/questionService';
import { useToast } from '@/composables/useToast';
import { fromLocalInput, toLocalInput } from '@/utils/format';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    pkg: { type: Object, default: null },
    categories: { type: Array, default: () => [] },
});

const emit = defineEmits(['update:modelValue', 'saved', 'manage-categories']);

const toast = useToast();
const saving = ref(false);
const errors = ref({});

const form = reactive({
    title: '',
    category_id: '',
    description: '',
    duration_minutes: 60,
    passing_score: 70,
    start_at: '',
    end_at: '',
    shuffle_questions: false,
    shuffle_options: false,
    show_answer_review: false,
});

watch(
    () => props.modelValue,
    (open) => {
        if (!open) {
            return;
        }

        errors.value = {};
        const p = props.pkg;

        Object.assign(form, {
            title: p?.title ?? '',
            category_id: p?.category_id ?? '',
            description: p?.description ?? '',
            duration_minutes: p?.duration_minutes ?? 60,
            passing_score: p?.passing_score ?? 70,
            start_at: toLocalInput(p?.start_at),
            end_at: toLocalInput(p?.end_at),
            shuffle_questions: p?.shuffle_questions ?? false,
            shuffle_options: p?.shuffle_options ?? false,
            show_answer_review: p?.show_answer_review ?? false,
        });
    }
);

async function submit() {
    saving.value = true;
    errors.value = {};

    const payload = {
        ...form,
        category_id: form.category_id === '' ? null : form.category_id,
        start_at: fromLocalInput(form.start_at),
        end_at: fromLocalInput(form.end_at),
    };

    try {
        const result = props.pkg
            ? await packageApi.update(props.pkg.id, payload)
            : await packageApi.create(payload);

        toast.success(result.message);
        emit('saved', result.data);
        emit('update:modelValue', false);
    } catch (error) {
        if (error.response?.status === 422) {
            errors.value = error.response.data.errors ?? {};
        } else {
            toast.error(error.response?.data?.message ?? 'Gagal menyimpan paket soal.');
        }
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <BaseModal
        :model-value="modelValue"
        :title="pkg ? 'Edit paket soal' : 'Buat paket soal'"
        size="lg"
        :closable="!saving"
        @update:model-value="emit('update:modelValue', $event)"
    >
        <form class="form-grid" novalidate @submit.prevent="submit">
            <FormField class="is-full" label="Judul paket" for-id="pk_title" required :error="errors.title?.[0]">
                <input id="pk_title" v-model="form.title" class="form-control" :class="{ 'form-control--error': errors.title }" maxlength="150" autofocus />
            </FormField>

            <FormField class="is-full" label="Mata pelajaran / kategori" for-id="pk_category" :error="errors.category_id?.[0]">
                <div class="row-input">
                    <SingleSelect id="pk_category" v-model="form.category_id" :options="categories" placeholder="Tanpa kategori" clearable />
                    <button type="button" class="btn btn--ghost btn--sm" @click="emit('manage-categories')">
                        <i class="bi bi-tags"></i> Kelola
                    </button>
                </div>
            </FormField>

            <FormField class="is-full" label="Deskripsi" for-id="pk_desc" :error="errors.description?.[0]">
                <textarea id="pk_desc" v-model="form.description" class="form-control" maxlength="2000" rows="3"></textarea>
            </FormField>

            <FormField label="Durasi ujian (menit)" for-id="pk_duration" required :error="errors.duration_minutes?.[0]">
                <input id="pk_duration" v-model.number="form.duration_minutes" type="number" min="1" max="600" class="form-control" :class="{ 'form-control--error': errors.duration_minutes }" />
            </FormField>

            <FormField label="Nilai minimum lulus (%)" for-id="pk_pass" required :error="errors.passing_score?.[0]">
                <input id="pk_pass" v-model.number="form.passing_score" type="number" min="0" max="100" class="form-control" :class="{ 'form-control--error': errors.passing_score }" />
            </FormField>

            <FormField label="Dapat dikerjakan mulai" for-id="pk_start" hint="Waktu WITA. Kosongkan jika tanpa batas awal." :error="errors.start_at?.[0]">
                <DateTimeInput id="pk_start" v-model="form.start_at" default-time="08:00" :invalid="Boolean(errors.start_at)" />
            </FormField>

            <FormField label="Dapat dikerjakan sampai" for-id="pk_end" hint="Waktu WITA. Kosongkan jika tanpa batas akhir." :error="errors.end_at?.[0]">
                <DateTimeInput id="pk_end" v-model="form.end_at" default-time="23:59" :invalid="Boolean(errors.end_at)" />
            </FormField>

            <div class="is-full stack">
                <label class="switch">
                    <input v-model="form.shuffle_questions" type="checkbox" />
                    <span class="switch__track"></span>
                    <span>Acak urutan soal</span>
                </label>
                <label class="switch">
                    <input v-model="form.shuffle_options" type="checkbox" />
                    <span class="switch__track"></span>
                    <span>Acak urutan pilihan jawaban</span>
                </label>
                <label class="switch">
                    <input v-model="form.show_answer_review" type="checkbox" />
                    <span class="switch__track"></span>
                    <span>Izinkan student melihat detail jawaban dan pembahasan</span>
                </label>
            </div>

            <button type="submit" hidden></button>
        </form>

        <template #footer>
            <button type="button" class="btn btn--ghost btn--sm" :disabled="saving" @click="emit('update:modelValue', false)">Batal</button>
            <button type="button" class="btn btn--primary btn--sm" :disabled="saving" @click="submit">
                <span v-if="saving" class="spinner spinner--sm"></span>
                {{ pkg ? 'Simpan perubahan' : 'Buat paket' }}
            </button>
        </template>
    </BaseModal>
</template>
