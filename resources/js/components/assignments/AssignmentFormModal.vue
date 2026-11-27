<script setup>
import { computed, reactive, ref, watch } from 'vue';
import BaseModal from '@/components/common/BaseModal.vue';
import FormField from '@/components/common/FormField.vue';
import SingleSelect from '@/components/common/SingleSelect.vue';
import DateTimeInput from '@/components/common/DateTimeInput.vue';
import StudentPicker from './StudentPicker.vue';
import { assignmentApi } from '@/services/assignmentService';
import { useToast } from '@/composables/useToast';
import { formatDateTime, fromLocalInput, toLocalInput } from '@/utils/format';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    // null = buat baru; objek = edit jadwal assignment tersebut
    assignment: { type: Object, default: null },
});

const emit = defineEmits(['update:modelValue', 'saved']);

const toast = useToast();

const form = reactive({ question_package_id: '', start_at: '', deadline_at: '', duration_minutes: 60 });
const selectedIds = ref([]);
const packages = ref([]);
const students = ref([]);
const packagesLoading = ref(false);
const studentsLoading = ref(false);
const studentsError = ref('');
const errors = ref({});
const saving = ref(false);

const isEdit = computed(() => props.assignment !== null);

const selectedPackage = computed(
    () => packages.value.find((p) => String(p.id) === String(form.question_package_id)) ?? null
);

const locked = computed(() => {
    const c = props.assignment?.counts;

    return Boolean(c && c.in_progress + c.completed > 0);
});

const studentError = computed(() => {
    if (errors.value.student_ids?.[0]) {
        return errors.value.student_ids[0];
    }

    const key = Object.keys(errors.value).find((k) => k.startsWith('student_ids.'));

    return key ? errors.value[key][0] : '';
});

const canSubmit = computed(() => isEdit.value || (form.question_package_id !== '' && selectedIds.value.length > 0));

function defaultDeadline() {
    const date = toLocalInput(new Date(Date.now() + 7 * 24 * 3600 * 1000).toISOString());

    return `${date.slice(0, 10)}T23:59`;
}

async function loadPackages() {
    packagesLoading.value = true;

    try {
        packages.value = await assignmentApi.packageOptions();
    } catch {
        packages.value = [];
        toast.error('Daftar paket soal tidak dapat dimuat.');
    } finally {
        packagesLoading.value = false;
    }
}

async function loadStudents(packageId) {
    studentsLoading.value = true;
    studentsError.value = '';

    try {
        students.value = await assignmentApi.studentOptions(packageId);
    } catch {
        students.value = [];
        studentsError.value = 'Daftar student tidak dapat dimuat.';
    } finally {
        studentsLoading.value = false;
    }
}

watch(
    () => props.modelValue,
    (open) => {
        if (!open) {
            return;
        }

        errors.value = {};
        selectedIds.value = [];
        students.value = [];

        if (props.assignment) {
            Object.assign(form, {
                question_package_id: props.assignment.package?.id ?? '',
                start_at: toLocalInput(props.assignment.start_at),
                deadline_at: toLocalInput(props.assignment.deadline_at),
                duration_minutes: props.assignment.duration_minutes,
            });
        } else {
            Object.assign(form, { question_package_id: '', start_at: '', deadline_at: defaultDeadline(), duration_minutes: 60 });
            loadPackages();
        }
    }
);

watch(
    () => form.question_package_id,
    async (id) => {
        if (isEdit.value) {
            return;
        }

        selectedIds.value = [];
        students.value = [];

        if (!id) {
            return;
        }

        if (selectedPackage.value) {
            form.duration_minutes = selectedPackage.value.duration_minutes;
        }

        await loadStudents(id);
    }
);

async function submit() {
    saving.value = true;
    errors.value = {};

    const payload = {
        start_at: fromLocalInput(form.start_at),
        deadline_at: fromLocalInput(form.deadline_at),
        duration_minutes: form.duration_minutes,
    };

    if (!isEdit.value) {
        payload.question_package_id = form.question_package_id;
        payload.student_ids = selectedIds.value;
    }

    try {
        const result = isEdit.value
            ? await assignmentApi.update(props.assignment.id, payload)
            : await assignmentApi.create(payload);

        toast.success(result.message);
        emit('saved', result);
        emit('update:modelValue', false);
    } catch (error) {
        if (error.response?.status === 422) {
            errors.value = error.response.data.errors ?? {};

            if (errors.value.assignment?.[0]) {
                toast.error(errors.value.assignment[0]);
            }
        } else {
            toast.error(error.response?.data?.message ?? 'Gagal menyimpan assignment.');
        }
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <BaseModal
        :model-value="modelValue"
        :title="isEdit ? 'Edit jadwal assignment' : 'Buat assignment'"
        size="lg"
        :closable="!saving"
        @update:model-value="emit('update:modelValue', $event)"
    >
        <form class="stack" novalidate @submit.prevent="submit">
            <template v-if="!isEdit">
                <FormField label="Paket soal" for-id="as_package" required :error="errors.question_package_id?.[0]">
                    <SingleSelect
                        id="as_package"
                        v-model="form.question_package_id"
                        :options="packages"
                        placeholder="Pilih paket soal"
                        :invalid="Boolean(errors.question_package_id)"
                        empty-text="Belum ada paket soal aktif."
                    />
                </FormField>

                <p v-if="!packagesLoading && !packages.length" class="notice">
                    <i class="bi bi-info-circle-fill"></i>
                    <span>
                        Belum ada paket soal aktif yang berisi soal. Buka
                        <RouterLink to="/teacher/question-packages">Paket Soal</RouterLink>, tambahkan soal, lalu aktifkan paketnya.
                    </span>
                </p>

                <p v-if="selectedPackage" class="notice notice--info">
                    <i class="bi bi-journal-text"></i>
                    <span>
                        {{ selectedPackage.questions_count }} soal, durasi bawaan {{ selectedPackage.duration_minutes }} menit.
                        <template v-if="selectedPackage.start_at || selectedPackage.end_at">
                            Paket hanya dapat dikerjakan
                            {{ selectedPackage.start_at ? formatDateTime(selectedPackage.start_at) : 'kapan saja' }}
                            sampai
                            {{ selectedPackage.end_at ? formatDateTime(selectedPackage.end_at) : 'tanpa batas' }}.
                        </template>
                    </span>
                </p>
            </template>

            <p v-else-if="assignment?.package" class="notice notice--info">
                <i class="bi bi-journal-text"></i>
                <span>Paket soal: <strong>{{ assignment.package.title }}</strong></span>
            </p>

            <p v-if="locked" class="notice">
                <i class="bi bi-lock-fill"></i>
                <span>Sudah ada student yang mulai mengerjakan, sehingga <strong>waktu mulai dan durasi dikunci</strong>. Deadline masih dapat diperpanjang.</span>
            </p>

            <div class="form-grid">
                <FormField label="Waktu mulai" for-id="as_start" :hint="isEdit ? 'Waktu WITA.' : 'Waktu WITA. Kosongkan untuk mulai sekarang.'" :error="errors.start_at?.[0]">
                    <DateTimeInput id="as_start" v-model="form.start_at" default-time="08:00" :disabled="locked" :invalid="Boolean(errors.start_at)" />
                </FormField>

                <FormField label="Deadline" for-id="as_deadline" required hint="Waktu WITA. Setelah deadline, student yang belum mulai menjadi Kedaluwarsa." :error="errors.deadline_at?.[0]">
                    <DateTimeInput id="as_deadline" v-model="form.deadline_at" default-time="23:59" :invalid="Boolean(errors.deadline_at)" />
                </FormField>

                <FormField label="Durasi pengerjaan (menit)" for-id="as_duration" required :error="errors.duration_minutes?.[0]">
                    <input id="as_duration" v-model.number="form.duration_minutes" type="number" min="1" max="600" class="form-control" :disabled="locked" :class="{ 'form-control--error': errors.duration_minutes }" />
                </FormField>
            </div>

            <template v-if="!isEdit">
                <span class="form-label">Student <span class="form-required">*</span></span>

                <p v-if="!form.question_package_id" class="muted">Pilih paket soal terlebih dahulu untuk menampilkan daftar student.</p>
                <StudentPicker v-else v-model="selectedIds" :students="students" :loading="studentsLoading" :error="studentsError" />

                <p v-if="studentError" class="form-error">{{ studentError }}</p>
            </template>

            <button type="submit" hidden></button>
        </form>

        <template #footer>
            <button type="button" class="btn btn--ghost btn--sm" :disabled="saving" @click="emit('update:modelValue', false)">Batal</button>
            <button type="button" class="btn btn--primary btn--sm" :disabled="saving || !canSubmit" @click="submit">
                <span v-if="saving" class="spinner spinner--sm"></span>
                <i v-else class="bi bi-send"></i>
                {{ isEdit ? 'Simpan jadwal' : `Berikan ke ${selectedIds.length} student` }}
            </button>
        </template>
    </BaseModal>
</template>
