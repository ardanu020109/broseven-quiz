<script setup>
import { computed, reactive, ref, watch } from 'vue';
import BaseModal from '@/components/common/BaseModal.vue';
import FormField from '@/components/common/FormField.vue';
import ImageUploadField from '@/components/common/ImageUploadField.vue';
import { questionApi } from '@/services/questionService';
import { useImageDraft } from '@/composables/useImageDraft';
import { useToast } from '@/composables/useToast';
import { uid } from '@/utils/uid';

const MAX_OPTIONS = 8;

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    packageId: { type: Number, required: true },
    question: { type: Object, default: null },
});

const emit = defineEmits(['update:modelValue', 'saved']);

const toast = useToast();
const image = useImageDraft();
const api = computed(() => questionApi(props.packageId));

const form = reactive({
    type: 'multiple_choice',
    body: '',
    explanation: '',
    weight: 1,
    reference_answer: '',
    similarity_threshold: 80,
    options: [],
});

const errors = ref({});
const localError = ref('');
const saving = ref(false);

const letter = (i) => String.fromCharCode(65 + i);
const blankOptions = () => Array.from({ length: 4 }, () => ({ uid: uid(), id: null, body: '', is_correct: false }));

watch(
    () => props.modelValue,
    (open) => {
        if (!open) {
            return;
        }

        errors.value = {};
        localError.value = '';
        const q = props.question;

        Object.assign(form, {
            type: q?.type ?? 'multiple_choice',
            body: q?.body ?? '',
            explanation: q?.explanation ?? '',
            weight: q?.weight ?? 1,
            reference_answer: q?.reference_answer ?? '',
            similarity_threshold: q?.similarity_threshold ?? 80,
            options:
                q?.type === 'multiple_choice' && q.options?.length
                    ? q.options.map((o) => ({ uid: uid(), id: o.id, body: o.body, is_correct: o.is_correct }))
                    : blankOptions(),
        });

        image.reset(q?.image_url ?? null);
    }
);

function markCorrect(index) {
    form.options.forEach((option, i) => {
        option.is_correct = i === index;
    });
}

function addOption() {
    if (form.options.length < MAX_OPTIONS) {
        form.options.push({ uid: uid(), id: null, body: '', is_correct: false });
    }
}

function removeOption(index) {
    if (form.options.length > 2) {
        form.options.splice(index, 1);
    }
}

function buildFormData() {
    const fd = new FormData();

    fd.append('type', form.type);
    fd.append('body', form.body);
    fd.append('weight', form.weight);
    fd.append('explanation', form.explanation ?? '');

    if (form.type === 'multiple_choice') {
        form.options.forEach((option, i) => {
            if (option.id) {
                fd.append(`options[${i}][id]`, option.id);
            }

            fd.append(`options[${i}][body]`, option.body);
            fd.append(`options[${i}][is_correct]`, option.is_correct ? '1' : '0');
        });
    } else {
        fd.append('reference_answer', form.reference_answer);
        fd.append('similarity_threshold', form.similarity_threshold);
    }

    if (image.file.value) {
        fd.append('image', image.file.value);
    }

    fd.append('remove_image', image.removed.value ? '1' : '0');

    return fd;
}

async function submit() {
    errors.value = {};
    localError.value = '';

    if (form.type === 'multiple_choice' && !form.options.some((option) => option.is_correct)) {
        localError.value = 'Pilih satu jawaban yang benar.';
        return;
    }

    saving.value = true;

    try {
        if (props.question) {
            await api.value.update(props.question.id, buildFormData());
            toast.success('Soal berhasil diperbarui.');
        } else {
            await api.value.create(buildFormData());
            toast.success('Soal berhasil ditambahkan.');
        }

        emit('saved');
        emit('update:modelValue', false);
    } catch (error) {
        if (error.response?.status === 422) {
            errors.value = error.response.data.errors ?? {};

            if (errors.value.package?.[0]) {
                toast.error(errors.value.package[0]);
            }
        } else {
            toast.error(error.response?.data?.message ?? 'Gagal menyimpan soal.');
        }
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <BaseModal
        :model-value="modelValue"
        :title="question ? 'Edit soal' : 'Tambah soal'"
        size="lg"
        :closable="!saving"
        @update:model-value="emit('update:modelValue', $event)"
    >
        <form class="stack" novalidate @submit.prevent="submit">
            <div class="segmented" role="tablist" aria-label="Jenis soal">
                <button type="button" class="segmented__item" :class="{ 'is-active': form.type === 'multiple_choice' }" @click="form.type = 'multiple_choice'">
                    <i class="bi bi-ui-radios"></i> Pilihan ganda
                </button>
                <button type="button" class="segmented__item" :class="{ 'is-active': form.type === 'essay' }" @click="form.type = 'essay'">
                    <i class="bi bi-text-paragraph"></i> Essay
                </button>
            </div>

            <FormField label="Pertanyaan" for-id="q_body" required :error="errors.body?.[0]">
                <textarea id="q_body" v-model="form.body" class="form-control" :class="{ 'form-control--error': errors.body }" maxlength="5000" rows="4"></textarea>
            </FormField>

            <ImageUploadField
                :draft="image"
                label="Gambar soal (opsional)"
                hint="PNG, JPG, atau WebP, maksimal 2 MB."
                pending-text="Gambar baru dipilih. Akan tersimpan saat Anda menekan tombol Simpan."
                removed-text="Gambar akan dihapus saat Anda menekan tombol Simpan."
                :error="errors.image?.[0]"
            />

            <!-- Pilihan ganda -->
            <div v-if="form.type === 'multiple_choice'" class="stack">
                <span class="form-label">Pilihan jawaban <span class="form-required">*</span></span>

                <div v-for="(option, i) in form.options" :key="option.uid" class="option-editor">
                    <label class="option-editor__correct" title="Tandai sebagai jawaban benar">
                        <input type="radio" name="correct-option" :checked="option.is_correct" @change="markCorrect(i)" />
                        <span class="option-list__letter">{{ letter(i) }}</span>
                    </label>
                    <input
                        v-model="option.body"
                        class="form-control"
                        :class="{ 'form-control--error': errors[`options.${i}.body`] }"
                        maxlength="1000"
                        :placeholder="`Pilihan ${letter(i)}`"
                        :aria-label="`Pilihan ${letter(i)}`"
                    />
                    <button type="button" class="icon-btn icon-btn--danger" :disabled="form.options.length <= 2" aria-label="Hapus pilihan" @click="removeOption(i)">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <p v-if="errors.options?.[0] || localError" class="form-error">{{ errors.options?.[0] || localError }}</p>
                <p v-else class="form-hint">Klik lingkaran huruf untuk menandai jawaban yang benar (tepat satu). Maksimal {{ MAX_OPTIONS }} pilihan.</p>

                <div>
                    <button type="button" class="btn btn--ghost btn--sm" :disabled="form.options.length >= MAX_OPTIONS" @click="addOption">
                        <i class="bi bi-plus-lg"></i> Tambah pilihan
                    </button>
                </div>
            </div>

            <!-- Essay -->
            <div v-else class="stack">
                <FormField label="Jawaban referensi (kunci jawaban)" for-id="q_ref" required hint="Jawaban student dibandingkan dengan teks ini menggunakan kemiripan teks." :error="errors.reference_answer?.[0]">
                    <textarea id="q_ref" v-model="form.reference_answer" class="form-control" :class="{ 'form-control--error': errors.reference_answer }" maxlength="5000" rows="4"></textarea>
                </FormField>

                <FormField label="Kemiripan minimum agar dianggap benar (%)" for-id="q_threshold" hint="Default 80%." :error="errors.similarity_threshold?.[0]">
                    <div class="range-row">
                        <input v-model.number="form.similarity_threshold" type="range" min="1" max="100" aria-label="Kemiripan minimum" />
                        <input id="q_threshold" v-model.number="form.similarity_threshold" type="number" min="1" max="100" class="form-control" />
                    </div>
                </FormField>
            </div>

            <div class="form-grid">
                <FormField label="Bobot nilai" for-id="q_weight" required :error="errors.weight?.[0]">
                    <input id="q_weight" v-model.number="form.weight" type="number" step="0.01" min="0.01" max="1000" class="form-control" :class="{ 'form-control--error': errors.weight }" />
                </FormField>
            </div>

            <FormField label="Pembahasan (opsional)" for-id="q_explain" :error="errors.explanation?.[0]">
                <textarea id="q_explain" v-model="form.explanation" class="form-control" maxlength="3000" rows="3"></textarea>
            </FormField>

            <button type="submit" hidden></button>
        </form>

        <template #footer>
            <button type="button" class="btn btn--ghost btn--sm" :disabled="saving" @click="emit('update:modelValue', false)">Batal</button>
            <button type="button" class="btn btn--primary btn--sm" :disabled="saving" @click="submit">
                <span v-if="saving" class="spinner spinner--sm"></span>
                {{ question ? 'Simpan perubahan' : 'Tambah soal' }}
            </button>
        </template>
    </BaseModal>
</template>
