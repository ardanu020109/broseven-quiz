<script setup>
import { computed, reactive, ref, watch } from 'vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import FormField from '@/components/common/FormField.vue';
import ConfirmDialog from '@/components/common/ConfirmDialog.vue';
import { useAuth } from '@/composables/useAuth';
import { useToast } from '@/composables/useToast';
import { deletePhoto, updatePassword, updateProfile, uploadPhoto } from '@/services/profileService';
import { formatDateTime, initials } from '@/utils/format';

const { user, setUser } = useAuth();
const toast = useToast();

const profile = reactive({ name: '', username: '', email: '' });
const profileErrors = ref({});
const profileSaving = ref(false);

const password = reactive({ current_password: '', password: '', password_confirmation: '' });
const passwordErrors = ref({});
const passwordSaving = ref(false);

const photoInput = ref(null);
const photoBusy = ref(false);
const photoError = ref('');
const deletePhotoOpen = ref(false);

function fillProfile() {
    profile.name = user.value?.name ?? '';
    profile.username = user.value?.username ?? '';
    profile.email = user.value?.email ?? '';
}

watch(user, fillProfile, { immediate: true });

const profileDirty = computed(
    () =>
        profile.name !== (user.value?.name ?? '') ||
        profile.username !== (user.value?.username ?? '') ||
        profile.email !== (user.value?.email ?? '')
);

async function saveProfile() {
    profileSaving.value = true;
    profileErrors.value = {};

    try {
        setUser(await updateProfile({ ...profile }));
        toast.success('Profil berhasil diperbarui.');
    } catch (error) {
        if (error.response?.status === 422) {
            profileErrors.value = error.response.data.errors ?? {};
        } else {
            toast.error(error.response?.data?.message ?? 'Gagal menyimpan profil.');
        }
    } finally {
        profileSaving.value = false;
    }
}

async function savePassword() {
    passwordSaving.value = true;
    passwordErrors.value = {};

    try {
        const result = await updatePassword({ ...password });
        Object.assign(password, { current_password: '', password: '', password_confirmation: '' });
        toast.success(result.message);
    } catch (error) {
        if (error.response?.status === 422) {
            passwordErrors.value = error.response.data.errors ?? {};
        } else {
            toast.error(error.response?.data?.message ?? 'Gagal mengubah password.');
        }
    } finally {
        passwordSaving.value = false;
    }
}

async function onPhoto(event) {
    const file = event.target.files?.[0];
    event.target.value = '';

    if (!file) {
        return;
    }

    photoError.value = '';

    if (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type)) {
        photoError.value = 'Format foto harus JPG, PNG, atau WebP.';
        return;
    }

    if (file.size > 2 * 1024 * 1024) {
        photoError.value = 'Ukuran foto maksimal 2 MB.';
        return;
    }

    photoBusy.value = true;

    try {
        setUser(await uploadPhoto(file));
        toast.success('Foto profil berhasil diperbarui.');
    } catch (error) {
        photoError.value = error.response?.data?.errors?.photo?.[0] ?? error.response?.data?.message ?? 'Gagal mengunggah foto.';
    } finally {
        photoBusy.value = false;
    }
}

async function removePhoto() {
    photoBusy.value = true;

    try {
        setUser(await deletePhoto());
        deletePhotoOpen.value = false;
        toast.success('Foto profil dihapus.');
    } catch (error) {
        toast.error(error.response?.data?.message ?? 'Gagal menghapus foto.');
    } finally {
        photoBusy.value = false;
    }
}
</script>

<template>
    <div>
        <PageHeader
            title="Pengaturan Akun"
            subtitle="Kelola profil, foto, dan keamanan akun Anda."
            :breadcrumbs="[{ label: 'Dashboard', to: user?.dashboard_path ?? '/' }, { label: 'Pengaturan Akun' }]"
        />

        <div v-if="user" class="settings-grid">
            <section class="panel profile-card">
                <span class="avatar avatar--lg">
                    <img v-if="user.profile_photo_url" :src="user.profile_photo_url" :alt="user.name" />
                    <template v-else>{{ initials(user.name) }}</template>
                </span>

                <div>
                    <h2>{{ user.name }}</h2>
                    <p class="muted">@{{ user.username }}</p>
                    <span class="badge">{{ user.role_label }}</span>
                </div>

                <div class="profile-card__actions">
                    <button type="button" class="btn btn--ghost btn--sm" :disabled="photoBusy" @click="photoInput.click()">
                        <span v-if="photoBusy" class="spinner spinner--sm"></span>
                        <i v-else class="bi bi-camera"></i>
                        {{ user.profile_photo_url ? 'Ganti foto' : 'Unggah foto' }}
                    </button>
                    <button v-if="user.profile_photo_url" type="button" class="btn btn--ghost btn--sm" :disabled="photoBusy" @click="deletePhotoOpen = true">
                        <i class="bi bi-trash"></i> Hapus
                    </button>
                    <input ref="photoInput" type="file" accept="image/png,image/jpeg,image/webp" @change="onPhoto" />
                </div>

                <p v-if="photoError" class="form-error">{{ photoError }}</p>
                <p v-else class="form-hint">JPG, PNG, atau WebP, maksimal 2 MB.</p>

                <p class="form-hint">Login terakhir: {{ formatDateTime(user.last_login_at) }}</p>
            </section>

            <div class="settings-stack">
                <section class="panel">
                    <h2 class="panel__title">Informasi akun</h2>
                    <p class="panel__lead">Perubahan username akan dipakai untuk login berikutnya.</p>

                    <form class="form-grid" novalidate @submit.prevent="saveProfile">
                        <FormField label="Nama lengkap" for-id="set_name" required :error="profileErrors.name?.[0]">
                            <input id="set_name" v-model="profile.name" class="form-control" :class="{ 'form-control--error': profileErrors.name }" maxlength="100" />
                        </FormField>

                        <FormField label="Username" for-id="set_username" required :error="profileErrors.username?.[0]">
                            <input id="set_username" v-model="profile.username" class="form-control" :class="{ 'form-control--error': profileErrors.username }" maxlength="50" autocomplete="username" />
                        </FormField>

                        <FormField class="is-full" label="Email" for-id="set_email" :error="profileErrors.email?.[0]">
                            <input id="set_email" v-model="profile.email" type="email" class="form-control" :class="{ 'form-control--error': profileErrors.email }" maxlength="120" autocomplete="email" />
                        </FormField>

                        <div class="is-full">
                            <button type="submit" class="btn btn--primary btn--sm" :disabled="profileSaving || !profileDirty">
                                <span v-if="profileSaving" class="spinner spinner--sm"></span>
                                Simpan perubahan
                            </button>
                        </div>
                    </form>
                </section>

                <section class="panel">
                    <h2 class="panel__title">Ubah password</h2>
                    <p class="panel__lead">Setelah diubah, perangkat lain akan keluar otomatis.</p>

                    <form class="form-grid" novalidate @submit.prevent="savePassword">
                        <FormField class="is-full" label="Password saat ini" for-id="set_current" required :error="passwordErrors.current_password?.[0]">
                            <input id="set_current" v-model="password.current_password" type="password" class="form-control" :class="{ 'form-control--error': passwordErrors.current_password }" autocomplete="current-password" />
                        </FormField>

                        <FormField label="Password baru" for-id="set_new" required hint="Minimal 8 karakter, mengandung huruf dan angka." :error="passwordErrors.password?.[0]">
                            <input id="set_new" v-model="password.password" type="password" class="form-control" :class="{ 'form-control--error': passwordErrors.password }" autocomplete="new-password" />
                        </FormField>

                        <FormField label="Ulangi password baru" for-id="set_confirm" required>
                            <input id="set_confirm" v-model="password.password_confirmation" type="password" class="form-control" autocomplete="new-password" />
                        </FormField>

                        <div class="is-full">
                            <button type="submit" class="btn btn--primary btn--sm" :disabled="passwordSaving || !password.current_password || !password.password">
                                <span v-if="passwordSaving" class="spinner spinner--sm"></span>
                                Ubah password
                            </button>
                        </div>
                    </form>
                </section>
            </div>
        </div>

        <ConfirmDialog
            v-model="deletePhotoOpen"
            title="Hapus foto profil?"
            message="Foto profil Anda akan dihapus dan diganti dengan inisial nama."
            confirm-text="Ya, hapus"
            danger
            :loading="photoBusy"
            @confirm="removePhoto"
        />
    </div>
</template>
