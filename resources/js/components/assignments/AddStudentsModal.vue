<script setup>
import { ref, watch } from 'vue';
import BaseModal from '@/components/common/BaseModal.vue';
import StudentPicker from './StudentPicker.vue';
import { assignmentApi } from '@/services/assignmentService';
import { useToast } from '@/composables/useToast';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    assignment: { type: Object, default: null },
});

const emit = defineEmits(['update:modelValue', 'saved']);

const toast = useToast();

const students = ref([]);
const selectedIds = ref([]);
const loading = ref(false);
const loadError = ref('');
const saving = ref(false);
const error = ref('');

watch(
    () => props.modelValue,
    async (open) => {
        if (!open || !props.assignment) {
            return;
        }

        selectedIds.value = [];
        error.value = '';
        loadError.value = '';
        loading.value = true;

        try {
            students.value = await assignmentApi.studentOptions(props.assignment.package?.id);
        } catch {
            students.value = [];
            loadError.value = 'Daftar student tidak dapat dimuat.';
        } finally {
            loading.value = false;
        }
    }
);

async function submit() {
    saving.value = true;
    error.value = '';

    try {
        const result = await assignmentApi.addStudents(props.assignment.id, selectedIds.value);
        toast.success(result.message);
        emit('saved');
        emit('update:modelValue', false);
    } catch (e) {
        error.value =
            e.response?.data?.errors?.student_ids?.[0] ??
            e.response?.data?.errors?.assignment?.[0] ??
            e.response?.data?.message ??
            'Gagal menambah student.';
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <BaseModal :model-value="modelValue" title="Tambah student" size="lg" :closable="!saving" @update:model-value="emit('update:modelValue', $event)">
        <div class="stack">
            <p v-if="assignment?.package" class="notice notice--info">
                <i class="bi bi-journal-text"></i>
                <span>Student baru akan mendapat paket <strong>{{ assignment.package.title }}</strong> dengan jadwal assignment ini.</span>
            </p>

            <StudentPicker v-model="selectedIds" :students="students" :loading="loading" :error="loadError" />

            <p v-if="error" class="form-error" role="alert">{{ error }}</p>
        </div>

        <template #footer>
            <button type="button" class="btn btn--ghost btn--sm" :disabled="saving" @click="emit('update:modelValue', false)">Batal</button>
            <button type="button" class="btn btn--primary btn--sm" :disabled="saving || !selectedIds.length" @click="submit">
                <span v-if="saving" class="spinner spinner--sm"></span>
                <i v-else class="bi bi-person-plus"></i>
                Tambahkan {{ selectedIds.length }} student
            </button>
        </template>
    </BaseModal>
</template>
