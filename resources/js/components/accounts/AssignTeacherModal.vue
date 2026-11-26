<script setup>
import { ref, watch } from 'vue';
import BaseModal from '@/components/common/BaseModal.vue';
import FormField from '@/components/common/FormField.vue';
import SingleSelect from '@/components/common/SingleSelect.vue';
import { assignTeacher } from '@/services/accountService';
import { useToast } from '@/composables/useToast';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    student: { type: Object, default: null },
    teachers: { type: Array, default: () => [] },
});

const emit = defineEmits(['update:modelValue', 'assigned']);

const toast = useToast();
const teacherId = ref('');
const saving = ref(false);
const error = ref('');

watch(
    () => props.modelValue,
    (open) => {
        if (open) {
            teacherId.value = props.student?.teacher?.id ?? '';
            error.value = '';
        }
    }
);

async function submit() {
    saving.value = true;
    error.value = '';

    try {
        const result = await assignTeacher([props.student.id], teacherId.value === '' ? null : teacherId.value);
        toast.success(result.message);
        emit('assigned');
        emit('update:modelValue', false);
    } catch (e) {
        error.value = e.response?.data?.errors?.teacher_id?.[0] ?? e.response?.data?.message ?? 'Gagal menetapkan teacher.';
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <BaseModal :model-value="modelValue" title="Tetapkan teacher" size="sm" :closable="!saving" @update:model-value="emit('update:modelValue', $event)">
        <div v-if="student" class="stack">
            <p>Pilih teacher pemilik untuk <strong>{{ student.name }}</strong>.</p>

            <FormField label="Teacher pemilik" for-id="assign_teacher" hint="Kosongkan pilihan untuk melepas kepemilikan." :error="error">
                <SingleSelect
                    id="assign_teacher"
                    v-model="teacherId"
                    :options="teachers"
                    sub-key="username"
                    placeholder="Belum ditetapkan"
                    clearable
                    :invalid="Boolean(error)"
                />
            </FormField>
        </div>

        <template #footer>
            <button type="button" class="btn btn--ghost btn--sm" :disabled="saving" @click="emit('update:modelValue', false)">Batal</button>
            <button type="button" class="btn btn--primary btn--sm" :disabled="saving" @click="submit">
                <span v-if="saving" class="spinner spinner--sm"></span>
                Simpan
            </button>
        </template>
    </BaseModal>
</template>
