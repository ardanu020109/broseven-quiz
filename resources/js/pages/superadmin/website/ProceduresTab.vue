<script setup>
import { reactive, ref } from 'vue';
import BaseModal from '@/components/common/BaseModal.vue';
import ConfirmDialog from '@/components/common/ConfirmDialog.vue';
import EmptyState from '@/components/common/EmptyState.vue';
import FormField from '@/components/common/FormField.vue';
import IconField from '@/components/common/IconField.vue';
import {
    createProcedure,
    deleteProcedure,
    reorderProcedures,
    updateProcedure,
} from '@/services/websiteService';
import { useToast } from '@/composables/useToast';
import { moveItem } from '@/utils/list';

const items = defineModel({ type: Array, default: () => [] });
const toast = useToast();

const modalOpen = ref(false);
const editingId = ref(null);
const saving = ref(false);
const errors = ref({});
const form = reactive({ title: '', description: '', icon: 'check2-circle', is_active: true });

const deleting = ref(null);
const deleteLoading = ref(false);
const busyId = ref(null);

function openCreate() {
    editingId.value = null;
    Object.assign(form, { title: '', description: '', icon: 'check2-circle', is_active: true });
    errors.value = {};
    modalOpen.value = true;
}

function openEdit(item) {
    editingId.value = item.id;
    Object.assign(form, {
        title: item.title,
        description: item.description,
        icon: item.icon ?? '',
        is_active: item.is_active,
    });
    errors.value = {};
    modalOpen.value = true;
}

async function submit() {
    saving.value = true;
    errors.value = {};

    try {
        if (editingId.value) {
            const updated = await updateProcedure(editingId.value, { ...form });
            items.value = items.value.map((item) => (item.id === updated.id ? updated : item));
            toast.success('Prosedur kerja berhasil diperbarui.');
        } else {
            const created = await createProcedure({ ...form });
            items.value = [...items.value, created];
            toast.success('Prosedur kerja berhasil ditambahkan.');
        }

        modalOpen.value = false;
    } catch (error) {
        if (error.response?.status === 422) {
            errors.value = error.response.data.errors ?? {};
        } else {
            toast.error(error.response?.data?.message ?? 'Gagal menyimpan prosedur kerja.');
        }
    } finally {
        saving.value = false;
    }
}

async function toggleActive(item) {
    busyId.value = item.id;

    try {
        const updated = await updateProcedure(item.id, { is_active: !item.is_active });
        items.value = items.value.map((current) => (current.id === updated.id ? updated : current));
        toast.success(updated.is_active ? 'Langkah diaktifkan.' : 'Langkah disembunyikan dari halaman publik.');
    } catch (error) {
        toast.error(error.response?.data?.message ?? 'Gagal mengubah status.');
    } finally {
        busyId.value = null;
    }
}

async function move(index, delta) {
    const previous = [...items.value];
    const next = [...previous];

    moveItem(next, index, delta);

    if (next.every((item, i) => item === previous[i])) {
        return;
    }

    items.value = next;

    try {
        await reorderProcedures(next.map((item) => item.id));
    } catch (error) {
        items.value = previous;
        toast.error('Gagal mengubah urutan.');
    }
}

async function confirmDelete() {
    deleteLoading.value = true;

    try {
        await deleteProcedure(deleting.value.id);
        items.value = items.value.filter((item) => item.id !== deleting.value.id);
        toast.success('Prosedur kerja berhasil dihapus.');
        deleting.value = null;
    } catch (error) {
        toast.error(error.response?.data?.message ?? 'Gagal menghapus prosedur kerja.');
    } finally {
        deleteLoading.value = false;
    }
}
</script>

<template>
    <div>
        <div class="panel__head">
            <div>
                <h2 class="panel__title">Prosedur Kerja</h2>
                <p class="panel__lead">Langkah-langkah yang tampil step-by-step di halaman depan. Perubahan di tab ini langsung dipublikasikan.</p>
            </div>
            <button type="button" class="btn btn--primary btn--sm" @click="openCreate">
                <i class="bi bi-plus-lg"></i> Tambah langkah
            </button>
        </div>

        <EmptyState
            v-if="!items.length"
            icon="list-ol"
            title="Belum ada prosedur kerja"
            text="Tambahkan langkah pertama untuk ditampilkan di halaman depan."
        >
            <button type="button" class="btn btn--primary btn--sm" @click="openCreate">
                <i class="bi bi-plus-lg"></i> Tambah langkah
            </button>
        </EmptyState>

        <div v-else class="item-list">
            <article v-for="(item, index) in items" :key="item.id" class="item-card" :class="{ 'item-card--inactive': !item.is_active }">
                <span class="item-card__number">{{ index + 1 }}</span>

                <div class="item-card__body">
                    <p class="item-card__title">
                        <i :class="['bi', `bi-${item.icon || 'check2-circle'}`]"></i>
                        {{ item.title }}
                        <span v-if="!item.is_active" class="badge badge--muted">Disembunyikan</span>
                    </p>
                    <p class="item-card__text">{{ item.description }}</p>
                </div>

                <div class="item-card__actions">
                    <button type="button" class="icon-btn" :disabled="index === 0" aria-label="Naikkan" @click="move(index, -1)">
                        <i class="bi bi-arrow-up"></i>
                    </button>
                    <button type="button" class="icon-btn" :disabled="index === items.length - 1" aria-label="Turunkan" @click="move(index, 1)">
                        <i class="bi bi-arrow-down"></i>
                    </button>
                    <button
                        type="button"
                        class="icon-btn"
                        :disabled="busyId === item.id"
                        :title="item.is_active ? 'Sembunyikan' : 'Tampilkan'"
                        :aria-label="item.is_active ? 'Sembunyikan' : 'Tampilkan'"
                        @click="toggleActive(item)"
                    >
                        <i :class="item.is_active ? 'bi bi-eye' : 'bi bi-eye-slash'"></i>
                    </button>
                    <button type="button" class="icon-btn" aria-label="Edit" @click="openEdit(item)">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <button type="button" class="icon-btn icon-btn--danger" aria-label="Hapus" @click="deleting = item">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </article>
        </div>

        <BaseModal v-model="modalOpen" :title="editingId ? 'Edit langkah' : 'Tambah langkah'" :closable="!saving">
            <form class="item-list" novalidate @submit.prevent="submit">
                <FormField label="Judul" for-id="proc_title" required :error="errors.title?.[0]">
                    <input id="proc_title" v-model="form.title" class="form-control" :class="{ 'form-control--error': errors.title }" maxlength="120" autofocus />
                </FormField>

                <FormField label="Deskripsi" for-id="proc_description" required :error="errors.description?.[0]">
                    <textarea id="proc_description" v-model="form.description" class="form-control" maxlength="500" rows="3"></textarea>
                </FormField>

                <IconField v-model="form.icon" id="proc_icon" :error="errors.icon?.[0]" />

                <label class="switch">
                    <input v-model="form.is_active" type="checkbox" />
                    <span class="switch__track"></span>
                    <span>Tampilkan di halaman publik</span>
                </label>

                <button type="submit" hidden></button>
            </form>

            <template #footer>
                <button type="button" class="btn btn--ghost btn--sm" :disabled="saving" @click="modalOpen = false">Batal</button>
                <button type="button" class="btn btn--primary btn--sm" :disabled="saving" @click="submit">
                    <span v-if="saving" class="spinner spinner--sm"></span>
                    Simpan
                </button>
            </template>
        </BaseModal>

        <ConfirmDialog
            :model-value="deleting !== null"
            title="Hapus langkah?"
            :message="deleting ? `Langkah &quot;${deleting.title}&quot; akan dihapus permanen.` : ''"
            confirm-text="Ya, hapus"
            danger
            :loading="deleteLoading"
            @update:model-value="deleting = null"
            @confirm="confirmDelete"
        />
    </div>
</template>
