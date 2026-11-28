<script setup>
import { reactive, ref, watch } from 'vue';
import BaseModal from '@/components/common/BaseModal.vue';
import SingleSelect from '@/components/common/SingleSelect.vue';
import FormField from '@/components/common/FormField.vue';
import { accountApi } from '@/services/accountService';
import { useToast } from '@/composables/useToast';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    role: { type: String, required: true },
    scope: { type: String, default: 'superadmin' },
    account: { type: Object, default: null },
    teachers: { type: Array, default: () => [] },
});

const emit = defineEmits(['update:modelValue', 'saved']);

const toast = useToast();
const isStudent = props.role === 'student';
const api = accountApi(isStudent ? 'students' : 'teachers', props.scope);
const roleLabel = isStudent ? 'Student' : 'Teacher';

const form = reactive({ name: '', username: '', email: '', password: '', teacher_id: '' });
const errors = ref({});
const saving = ref(false);
const showPassword = ref(false);

watch(
    () => props.modelValue,
    (open) => {
        if (!open) {
            return;
        }

        errors.value = {};
        showPassword.value = false;

        Object.assign(form, {
            name: props.account?.name ?? '',
            username: props.account?.username ?? '',
            email: props.account?.email ?? '',
            password: '',
            teacher_id: props.account?.teacher?.id ?? '',
        });
    }
);

async function submit() {
    saving.value = true;
    errors.value = {};

    const payload = { name: form.name, username: form.username, email: form.email };

    if (!props.account) {
        payload.password = form.password;
    }

    if (isStudent) {
        payload.teacher_id = form.teacher_id === '' ? null : form.teacher_id;
    }

    try {
        const result = props.account
            ? await api.update(props.account.id, payload)
            : await api.create(payload);

        toast.success(result.message);
        emit('saved', result);
        emit('update:modelValue', false);
    } catch (error) {
        if (error.response?.status === 422) {
            errors.value = error.response.data.errors ?? {};
        } else {
            toast.error(error.response?.data?.message ?? 'Gagal menyimpan data.');
        }
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <BaseModal
        :model-value="modelValue"
        :title="account ? `Edit ${roleLabel}` : `Tambah ${roleLabel}`"
        :closable="!saving"
        @update:model-value="emit('update:modelValue', $event)"
    >
        <form class="stack" novalidate @submit.prevent="submit">
            <FormField label="Nama lengkap" for-id="acc_name" required :error="errors.name?.[0]">
                <input id="acc_name" v-model="form.name" class="form-control" :class="{ 'form-control--error': errors.name }" maxlength="100" autofocus />
            </FormField>

            <FormField
                label="Username"
                for-id="acc_username"
                :required="!!account"
                :hint="account ? 'Huruf kecil, angka, titik, garis bawah, dan strip.' : 'Kosongkan untuk dibuat otomatis dari nama.'"
                :error="errors.username?.[0]"
            >
                <input id="acc_username" v-model="form.username" class="form-control" :class="{ 'form-control--error': errors.username }" maxlength="50" autocomplete="off" />
            </FormField>

            <FormField label="Email (opsional)" for-id="acc_email" :error="errors.email?.[0]">
                <input id="acc_email" v-model="form.email" type="email" class="form-control" :class="{ 'form-control--error': errors.email }" maxlength="120" autocomplete="off" />
            </FormField>

            <FormField
                v-if="!account"
                label="Password awal (opsional)"
                for-id="acc_password"
                :hint="`Kosongkan untuk memakai password default (${role}12345). Jika diisi: minimal 8 karakter, huruf dan angka.`"
                :error="errors.password?.[0]"
            >
                <div class="input-group input-group--toggle">
                    <input
                        id="acc_password"
                        v-model="form.password"
                        class="form-control"
                        :class="{ 'form-control--error': errors.password }"
                        :type="showPassword ? 'text' : 'password'"
                        autocomplete="new-password"
                        maxlength="100"
                        style="padding-left: 14px"
                    />
                    <button type="button" class="input-group__toggle" :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'" @click="showPassword = !showPassword">
                        <i :class="showPassword ? 'bi bi-eye-slash' : 'bi bi-eye'"></i>
                    </button>
                </div>
            </FormField>

            <FormField
                v-if="isStudent && scope === 'superadmin'"
                label="Teacher pemilik"
                for-id="acc_teacher"
                hint="Student tanpa teacher tidak dapat diberi ujian oleh teacher mana pun."
                :error="errors.teacher_id?.[0]"
            >
                <SingleSelect id="acc_teacher" v-model="form.teacher_id" :options="teachers" sub-key="username" placeholder="Belum ditetapkan" clearable />
            </FormField>

            <p v-if="account" class="form-hint">Untuk mengganti password, gunakan aksi <strong>Reset password</strong> pada tabel.</p>

            <button type="submit" hidden></button>
        </form>

        <template #footer>
            <button type="button" class="btn btn--ghost btn--sm" :disabled="saving" @click="emit('update:modelValue', false)">Batal</button>
            <button type="button" class="btn btn--primary btn--sm" :disabled="saving" @click="submit">
                <span v-if="saving" class="spinner spinner--sm"></span>
                {{ account ? 'Simpan perubahan' : 'Buat akun' }}
            </button>
        </template>
    </BaseModal>
</template>
