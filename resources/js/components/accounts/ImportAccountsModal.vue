<script setup>
import { computed, ref, watch } from 'vue';
import BaseModal from '@/components/common/BaseModal.vue';
import SingleSelect from '@/components/common/SingleSelect.vue';
import FormField from '@/components/common/FormField.vue';
import { accountApi } from '@/services/accountService';
import { blobErrorMessage, saveBlobResponse } from '@/utils/download';
import { useToast } from '@/composables/useToast';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    role: { type: String, required: true },
    scope: { type: String, default: 'superadmin' },
    teachers: { type: Array, default: () => [] },
});

const emit = defineEmits(['update:modelValue', 'imported']);

const toast = useToast();
const isStudent = props.role === 'student';
const api = accountApi(isStudent ? 'students' : 'teachers', props.scope);
const roleLabel = isStudent ? 'student' : 'teacher';

const step = ref('select'); // select | preview | result
const file = ref(null);
const fileInput = ref(null);
const teacherId = ref('');
const busy = ref(false);
const fileError = ref('');
const preview = ref(null);
const result = ref(null);

const canImport = computed(() => (preview.value?.summary.valid ?? 0) > 0);

watch(
    () => props.modelValue,
    (open) => {
        if (open) {
            step.value = 'select';
            file.value = null;
            teacherId.value = '';
            busy.value = false;
            fileError.value = '';
            preview.value = null;
            result.value = null;
        }
    }
);

function onFile(event) {
    const picked = event.target.files?.[0];
    event.target.value = '';

    if (!picked) {
        return;
    }

    fileError.value = '';

    if (!/\.(xlsx|xls|csv)$/i.test(picked.name)) {
        fileError.value = 'Format harus .xlsx, .xls, atau .csv.';
        return;
    }

    if (picked.size > 2 * 1024 * 1024) {
        fileError.value = 'Ukuran berkas maksimal 2 MB.';
        return;
    }

    file.value = picked;
}

function readError(error, fallback) {
    if (error.response?.status === 422) {
        const errors = error.response.data.errors ?? {};
        return errors.file?.[0] ?? Object.values(errors)[0]?.[0] ?? fallback;
    }

    return error.response?.data?.message ?? fallback;
}

async function runPreview() {
    busy.value = true;
    fileError.value = '';

    try {
        preview.value = await api.previewImport(file.value);
        step.value = 'preview';
    } catch (error) {
        fileError.value = readError(error, 'Berkas tidak dapat diperiksa.');
    } finally {
        busy.value = false;
    }
}

async function runImport() {
    busy.value = true;
    fileError.value = '';

    try {
        result.value = await api.importFile(file.value, isStudent ? teacherId.value : '');
        step.value = 'result';
        toast.success(result.value.message);
    } catch (error) {
        fileError.value = readError(error, 'Import gagal.');
        step.value = 'select';
    } finally {
        busy.value = false;
    }
}

async function downloadTemplate() {
    try {
        saveBlobResponse(await api.template(), `template-import-${props.role}.xlsx`);
    } catch (error) {
        toast.error(await blobErrorMessage(error, 'Gagal mengunduh template.'));
    }
}

function finish() {
    emit('imported', result.value);
    emit('update:modelValue', false);
}
</script>

<template>
    <BaseModal
        :model-value="modelValue"
        :title="`Import ${isStudent ? 'Student' : 'Teacher'} dari Excel`"
        size="lg"
        :closable="!busy && step !== 'result'"
        @update:model-value="emit('update:modelValue', $event)"
    >
        <!-- Langkah 1: pilih file -->
        <div v-if="step === 'select'" class="import-step">
            <div class="notice notice--info">
                <i class="bi bi-info-circle-fill"></i>
                <div>
                    Kolom: <strong>nama</strong> (wajib), <strong>username</strong> dan <strong>password</strong> (opsional).
                    Username kosong dibuat otomatis dari nama. Password kosong memakai password default
                    (<code>{{ role }}12345</code>). Maksimal 300 baris, ukuran 2 MB.
                </div>
            </div>

            <div class="drop-zone">
                <i class="bi bi-file-earmark-spreadsheet"></i>
                <p v-if="file"><strong>{{ file.name }}</strong></p>
                <p v-else class="muted">Pilih berkas .xlsx, .xls, atau .csv</p>
                <div class="chip-row" style="justify-content: center; margin: 0">
                    <button type="button" class="btn btn--ghost btn--sm" @click="fileInput.click()">
                        <i class="bi bi-upload"></i> {{ file ? 'Ganti berkas' : 'Pilih berkas' }}
                    </button>
                    <button type="button" class="btn btn--ghost btn--sm" @click="downloadTemplate">
                        <i class="bi bi-download"></i> Unduh template
                    </button>
                </div>
                <input ref="fileInput" type="file" accept=".xlsx,.xls,.csv" @change="onFile" />
            </div>

            <FormField v-if="isStudent && scope === 'superadmin'" label="Teacher pemilik (opsional)" for-id="imp_teacher" hint="Seluruh student yang diimport akan ditetapkan ke teacher ini.">
                <SingleSelect id="imp_teacher" v-model="teacherId" :options="teachers" sub-key="username" placeholder="Belum ditetapkan" clearable />
            </FormField>

            <p v-if="fileError" class="alert alert--danger" role="alert">{{ fileError }}</p>
        </div>

        <!-- Langkah 2: preview -->
        <div v-else-if="step === 'preview' && preview" class="import-step">
            <div class="chip-row">
                <span class="badge">{{ preview.summary.total }} baris</span>
                <span class="badge badge--success">{{ preview.summary.valid }} valid</span>
                <span v-if="preview.summary.invalid" class="badge badge--danger">{{ preview.summary.invalid }} bermasalah</span>
                <span v-if="preview.summary.generated_usernames" class="badge badge--muted">{{ preview.summary.generated_usernames }} username otomatis</span>
            </div>

            <p v-if="preview.summary.invalid" class="form-hint">
                Baris bermasalah akan dilewati. Baris yang valid tetap diimport.
            </p>

            <div class="mini-table-wrap">
                <table class="mini-table">
                    <thead>
                        <tr><th>Baris</th><th>Nama</th><th>Username</th><th>Password</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="row in preview.rows" :key="row.row" :class="{ 'is-error': !row.valid }">
                            <td>{{ row.row }}</td>
                            <td>{{ row.name || '-' }}</td>
                            <td>
                                <code v-if="row.username">{{ row.username }}</code>
                                <span v-else class="muted">-</span>
                                <span v-if="row.username_generated" class="cell-sub">otomatis</span>
                            </td>
                            <td>{{ row.password_source === 'default' ? 'Default' : 'Dari file' }}</td>
                            <td>
                                <span v-if="row.valid" class="badge badge--success">Valid</span>
                                <ul v-else class="error-list"><li v-for="message in row.errors" :key="message">{{ message }}</li></ul>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <p v-if="fileError" class="alert alert--danger" role="alert">{{ fileError }}</p>
        </div>

        <!-- Langkah 3: hasil -->
        <div v-else-if="step === 'result' && result" class="import-step">
            <div class="chip-row">
                <span class="badge">{{ result.summary.total }} baris</span>
                <span class="badge badge--success">{{ result.summary.success }} berhasil</span>
                <span v-if="result.summary.failed" class="badge badge--danger">{{ result.summary.failed }} gagal</span>
            </div>

            <div v-if="result.failed.length">
                <h4 class="detail-section-title">Baris yang gagal</h4>
                <div class="mini-table-wrap">
                    <table class="mini-table">
                        <thead><tr><th>Baris</th><th>Nama</th><th>Alasan</th></tr></thead>
                        <tbody>
                            <tr v-for="row in result.failed" :key="row.row" class="is-error">
                                <td>{{ row.row }}</td>
                                <td>{{ row.name || '-' }}</td>
                                <td><ul class="error-list"><li v-for="message in row.errors" :key="message">{{ message }}</li></ul></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <p class="form-hint">Klik <strong>Lanjut</strong> untuk melihat dan mengunduh kredensial {{ roleLabel }} yang baru dibuat.</p>
        </div>

        <template #footer>
            <template v-if="step === 'select'">
                <button type="button" class="btn btn--ghost btn--sm" :disabled="busy" @click="emit('update:modelValue', false)">Batal</button>
                <button type="button" class="btn btn--primary btn--sm" :disabled="busy || !file" @click="runPreview">
                    <span v-if="busy" class="spinner spinner--sm"></span>
                    <i v-else class="bi bi-search"></i> Periksa berkas
                </button>
            </template>

            <template v-else-if="step === 'preview'">
                <button type="button" class="btn btn--ghost btn--sm" :disabled="busy" @click="step = 'select'">Kembali</button>
                <button type="button" class="btn btn--primary btn--sm" :disabled="busy || !canImport" @click="runImport">
                    <span v-if="busy" class="spinner spinner--sm"></span>
                    <i v-else class="bi bi-cloud-upload"></i>
                    Import {{ preview?.summary.valid ?? 0 }} baris valid
                </button>
            </template>

            <template v-else>
                <button type="button" class="btn btn--primary btn--sm" @click="finish">Lanjut <i class="bi bi-arrow-right"></i></button>
            </template>
        </template>
    </BaseModal>
</template>
