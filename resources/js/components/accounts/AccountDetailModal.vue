<script setup>
import { computed, ref, watch } from 'vue';
import BaseModal from '@/components/common/BaseModal.vue';
import { accountApi } from '@/services/accountService';
import { activityIcon } from '@/utils/activity';
import { formatDateTime, initials, timeAgo } from '@/utils/format';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    accountId: { type: Number, default: null },
    role: { type: String, required: true },
    scope: { type: String, default: 'superadmin' },
});

const emit = defineEmits(['update:modelValue']);

const isStudent = props.role === 'student';
const api = accountApi(isStudent ? 'students' : 'teachers', props.scope);

const account = ref(null);
const loading = ref(false);
const error = ref('');

const stats = computed(() => {
    const s = account.value?.stats ?? {};

    return isStudent
        ? [{ label: 'Assignment ujian', value: s.assignments_total ?? 0 }]
        : [
              { label: 'Total student', value: s.students_total ?? 0 },
              { label: 'Student aktif', value: s.students_active ?? 0 },
              { label: 'Paket soal', value: s.packages_total ?? 0 },
              { label: 'Assignment', value: s.assignments_total ?? 0 },
          ];
});

watch(
    () => [props.modelValue, props.accountId],
    async ([open, id]) => {
        if (!open || !id) {
            return;
        }

        account.value = null;
        error.value = '';
        loading.value = true;

        try {
            account.value = await api.show(id);
        } catch (e) {
            error.value = e.response?.data?.message ?? 'Detail akun tidak dapat dimuat.';
        } finally {
            loading.value = false;
        }
    },
    { immediate: true }
);
</script>

<template>
    <BaseModal :model-value="modelValue" title="Detail akun" size="lg" @update:model-value="emit('update:modelValue', $event)">
        <div v-if="loading" class="state-block" role="status"><span class="spinner"></span></div>
        <div v-else-if="error" class="alert alert--danger" role="alert">{{ error }}</div>

        <template v-else-if="account">
            <div class="detail-head">
                <span class="avatar avatar--lg">
                    <img v-if="account.profile_photo_url" :src="account.profile_photo_url" :alt="account.name" />
                    <template v-else>{{ initials(account.name) }}</template>
                </span>
                <div>
                    <h3>{{ account.name }}</h3>
                    <p class="muted">@{{ account.username }}</p>
                    <span class="badge" :class="account.is_active ? 'badge--success' : 'badge--muted'">
                        {{ account.is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
            </div>

            <div class="detail-grid">
                <div class="detail-item"><small>Email</small><strong>{{ account.email ?? '-' }}</strong></div>
                <div class="detail-item" v-if="isStudent">
                    <small>Teacher</small>
                    <strong>{{ account.teacher?.name ?? 'Belum ditetapkan' }}</strong>
                </div>
                <div class="detail-item"><small>Terakhir login</small><strong>{{ formatDateTime(account.last_login_at) }}</strong></div>
                <div class="detail-item"><small>Dibuat</small><strong>{{ formatDateTime(account.created_at) }}</strong></div>
            </div>

            <h4 class="detail-section-title">Statistik</h4>
            <div class="detail-grid">
                <div v-for="item in stats" :key="item.label" class="detail-item">
                    <small>{{ item.label }}</small>
                    <strong>{{ item.value }}</strong>
                </div>
            </div>

            <h4 class="detail-section-title">Aktivitas terakhir</h4>
            <p v-if="!account.recent_activities.length" class="muted">Belum ada aktivitas tercatat.</p>
            <div v-else class="activity-list">
                <div v-for="item in account.recent_activities" :key="item.id" class="activity-item">
                    <span class="activity-item__icon"><i :class="`bi bi-${activityIcon(item.action)}`"></i></span>
                    <div class="activity-item__text">
                        {{ item.description }}
                        <div class="activity-item__meta">{{ timeAgo(item.created_at) }}</div>
                    </div>
                </div>
            </div>
        </template>

        <template #footer>
            <button type="button" class="btn btn--ghost btn--sm" @click="emit('update:modelValue', false)">Tutup</button>
        </template>
    </BaseModal>
</template>
