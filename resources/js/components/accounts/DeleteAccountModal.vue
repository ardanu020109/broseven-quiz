<script setup>
import { computed, ref, watch } from 'vue';
import BaseModal from '@/components/common/BaseModal.vue';
import SingleSelect from '@/components/common/SingleSelect.vue';
import FormField from '@/components/common/FormField.vue';
import { accountApi } from '@/services/accountService';
import { useToast } from '@/composables/useToast';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    account: { type: Object, default: null },
    role: { type: String, required: true },
    teachers: { type: Array, default: () => [] },
});

const emit = defineEmits(['update:modelValue', 'deleted']);

const toast = useToast();
const isStudent = props.role === 'student';
const api = accountApi(isStudent ? 'students' : 'teachers');

const confirmText = ref('');
const studentsAction = ref('');
const transferTo = ref('');
const errors = ref({});
const saving = ref(false);

const hasStudents = computed(() => !isStudent && (props.account?.students_count ?? 0) > 0);
const otherTeachers = computed(() => props.teachers.filter((teacher) => teacher.id !== props.account?.id));

const canSubmit = computed(() => {
    if (!props.account || confirmText.value.trim().toLowerCase() !== props.account.username.toLowerCase()) {
        return false;
    }

    if (hasStudents.value) {
        if (studentsAction.value === 'transfer') {
            return transferTo.value !== '';
        }

        return studentsAction.value === 'unassign';
    }

    return true;
});

watch(
    () => props.modelValue,
    (open) => {
        if (open) {
            confirmText.value = '';
            studentsAction.value = '';
            transferTo.value = '';
            errors.value = {};
        }
    }
);

async function submit() {
    saving.value = true;
    errors.value = {};

    const payload = { confirm_username: confirmText.value.trim() };

    if (hasStudents.value) {
        payload.students_action = studentsAction.value;

        if (studentsAction.value === 'transfer') {
            payload.transfer_to_teacher_id = transferTo.value;
        }
    }

    try {
        const result = await api.destroy(props.account.id, payload);
        toast.success(result.message);
        emit('deleted');
        emit('update:modelValue', false);
    } catch (error) {
        if (error.response?.status === 422) {
            errors.value = error.response.data.errors ?? {};
        } else {
            toast.error(error.response?.data?.message ?? 'Gagal menghapus akun.');
        }
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <BaseModal :model-value="modelValue" title="Hapus akun" :closable="!saving" @update:model-value="emit('update:modelValue', $event)">
        <div v-if="account" class="stack">
            <div class="notice">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <div>
                    Akun <strong>{{ account.name }}</strong> akan dihapus dan tidak dapat login lagi. Riwayat data
                    tetap tersimpan, dan username tidak dapat dipakai ulang.
                </div>
            </div>

            <template v-if="hasStudents">
                <p>
                    Teacher ini memiliki <strong>{{ account.students_count }} student</strong>. Apa yang harus
                    dilakukan terhadap student tersebut?
                </p>

                <label class="radio-card" :class="{ 'is-selected': studentsAction === 'unassign' }">
                    <input v-model="studentsAction" type="radio" value="unassign" />
                    <span><strong>Lepas kepemilikan</strong><br /><small class="muted">Student menjadi "belum ditetapkan" dan dapat ditetapkan ke teacher lain nanti.</small></span>
                </label>

                <label class="radio-card" :class="{ 'is-selected': studentsAction === 'transfer' }">
                    <input v-model="studentsAction" type="radio" value="transfer" />
                    <span><strong>Pindahkan ke teacher lain</strong></span>
                </label>

                <FormField v-if="studentsAction === 'transfer'" label="Teacher tujuan" for-id="del_transfer" :error="errors.transfer_to_teacher_id?.[0]">
                    <SingleSelect id="del_transfer" v-model="transferTo" :options="otherTeachers" sub-key="username" placeholder="Pilih teacher" />
                </FormField>

                <p v-if="errors.students_action" class="form-error">{{ errors.students_action[0] }}</p>
            </template>

            <FormField :label="`Ketik username (${account.username}) untuk konfirmasi`" for-id="del_confirm" :error="errors.confirm_username?.[0]">
                <input id="del_confirm" v-model="confirmText" class="form-control" autocomplete="off" />
            </FormField>
        </div>

        <template #footer>
            <button type="button" class="btn btn--ghost btn--sm" :disabled="saving" @click="emit('update:modelValue', false)">Batal</button>
            <button type="button" class="btn btn--secondary btn--sm" :disabled="saving || !canSubmit" @click="submit">
                <span v-if="saving" class="spinner spinner--sm"></span>
                <i v-else class="bi bi-trash"></i>
                Hapus akun
            </button>
        </template>
    </BaseModal>
</template>
