<script setup>
import { ref, watch } from 'vue';
import BaseModal from '@/components/common/BaseModal.vue';
import ConfirmDialog from '@/components/common/ConfirmDialog.vue';
import { categoryApi } from '@/services/questionService';
import { useToast } from '@/composables/useToast';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    categories: { type: Array, default: () => [] },
});

const emit = defineEmits(['update:modelValue', 'changed']);

const toast = useToast();
const name = ref('');
const error = ref('');
const saving = ref(false);
const deleting = ref(null);
const deleteLoading = ref(false);

watch(
    () => props.modelValue,
    (open) => {
        if (open) {
            name.value = '';
            error.value = '';
        }
    }
);

async function add() {
    if (!name.value.trim()) {
        return;
    }

    saving.value = true;
    error.value = '';

    try {
        const result = await categoryApi.create(name.value.trim());
        toast.success(result.message);
        name.value = '';
        emit('changed');
    } catch (e) {
        error.value = e.response?.data?.errors?.name?.[0] ?? e.response?.data?.message ?? 'Gagal menambah kategori.';
    } finally {
        saving.value = false;
    }
}

async function confirmDelete() {
    deleteLoading.value = true;

    try {
        const result = await categoryApi.destroy(deleting.value.id);
        toast.success(result.message);
        deleting.value = null;
        emit('changed');
    } catch (e) {
        toast.error(e.response?.data?.message ?? 'Gagal menghapus kategori.');
    } finally {
        deleteLoading.value = false;
    }
}
</script>

<template>
    <BaseModal :model-value="modelValue" title="Kelola kategori" size="sm" @update:model-value="emit('update:modelValue', $event)">
        <div class="stack">
            <form class="row-input" novalidate @submit.prevent="add">
                <input v-model="name" class="form-control" :class="{ 'form-control--error': error }" maxlength="80" placeholder="Nama kategori baru" aria-label="Nama kategori baru" />
                <button type="submit" class="btn btn--primary btn--sm" :disabled="saving || !name.trim()">
                    <span v-if="saving" class="spinner spinner--sm"></span>
                    <i v-else class="bi bi-plus-lg"></i> Tambah
                </button>
            </form>
            <p v-if="error" class="form-error">{{ error }}</p>

            <p v-if="!categories.length" class="muted">Belum ada kategori.</p>
            <div v-else class="item-list">
                <div v-for="category in categories" :key="category.id" class="item-card">
                    <div class="item-card__body">
                        <p class="item-card__title">{{ category.name }}</p>
                        <p class="item-card__text">{{ category.packages_count }} paket</p>
                    </div>
                    <button type="button" class="icon-btn icon-btn--danger" aria-label="Hapus kategori" @click="deleting = category">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>
        </div>

        <template #footer>
            <button type="button" class="btn btn--ghost btn--sm" @click="emit('update:modelValue', false)">Tutup</button>
        </template>
    </BaseModal>

    <ConfirmDialog
        :model-value="deleting !== null"
        title="Hapus kategori?"
        :message="deleting ? `Kategori &quot;${deleting.name}&quot; akan dihapus. Paket yang memakainya menjadi tanpa kategori.` : ''"
        confirm-text="Ya, hapus"
        danger
        :loading="deleteLoading"
        @update:model-value="deleting = null"
        @confirm="confirmDelete"
    />
</template>
