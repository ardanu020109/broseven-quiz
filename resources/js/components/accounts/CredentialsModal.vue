<script setup>
import { computed, ref, watch } from 'vue';
import BaseModal from '@/components/common/BaseModal.vue';
import ConfirmDialog from '@/components/common/ConfirmDialog.vue';
import { discardCredentials, downloadCredentials } from '@/services/accountService';
import { blobErrorMessage, saveBlobResponse } from '@/utils/download';
import { useToast } from '@/composables/useToast';

// payload: { items: [{ name, username, password }], token } | null
const props = defineProps({
    payload: { type: Object, default: null },
});

const emit = defineEmits(['close']);

const toast = useToast();

const open = computed(() => props.payload !== null);
const reveal = ref(false);
const downloaded = ref(false);
const downloading = ref(false);
const confirmClose = ref(false);

watch(
    () => props.payload,
    () => {
        reveal.value = false;
        downloaded.value = false;
        confirmClose.value = false;
    }
);

async function download() {
    downloading.value = true;

    try {
        const response = await downloadCredentials(props.payload.token);
        saveBlobResponse(response, 'kredensial.xlsx');
        downloaded.value = true;
        toast.success('Berkas kredensial berhasil diunduh.');
    } catch (error) {
        toast.error(await blobErrorMessage(error, 'Gagal mengunduh berkas kredensial.'));
    } finally {
        downloading.value = false;
    }
}

function requestClose() {
    if (!downloaded.value) {
        confirmClose.value = true;
        return;
    }

    finish();
}

function finish() {
    confirmClose.value = false;

    if (props.payload?.token && !downloaded.value) {
        discardCredentials(props.payload.token).catch(() => {});
    }

    emit('close');
}
</script>

<template>
    <BaseModal :model-value="open" title="Kredensial Akun" size="lg" :closable="false">
        <template v-if="payload">
            <div class="notice">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <div>
                    <strong>Simpan sekarang.</strong> Password hanya ditampilkan sekali dan tidak disimpan dalam
                    bentuk asli, sehingga tidak dapat dilihat lagi. Berkas Excel hanya dapat diunduh
                    <strong>satu kali</strong> dan kedaluwarsa dalam 15 menit.
                </div>
            </div>

            <div class="mini-table-wrap">
                <table class="mini-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nama</th>
                            <th>Username</th>
                            <th>Password awal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(item, index) in payload.items" :key="item.username">
                            <td>{{ index + 1 }}</td>
                            <td>{{ item.name }}</td>
                            <td><code>{{ item.username }}</code></td>
                            <td><code>{{ reveal ? item.password : '••••••••••' }}</code></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>

        <template #footer>
            <button type="button" class="btn btn--ghost btn--sm" @click="reveal = !reveal">
                <i :class="reveal ? 'bi bi-eye-slash' : 'bi bi-eye'"></i>
                {{ reveal ? 'Sembunyikan password' : 'Tampilkan password' }}
            </button>
            <button type="button" class="btn btn--primary btn--sm" :disabled="downloading || downloaded" @click="download">
                <span v-if="downloading" class="spinner spinner--sm"></span>
                <i v-else class="bi bi-file-earmark-excel"></i>
                {{ downloaded ? 'Sudah diunduh' : 'Unduh Excel' }}
            </button>
            <button type="button" class="btn btn--secondary btn--sm" @click="requestClose">Selesai</button>
        </template>
    </BaseModal>

    <ConfirmDialog
        v-model="confirmClose"
        title="Tutup tanpa mengunduh?"
        message="Anda belum mengunduh berkas kredensial. Setelah ditutup, password tidak dapat dilihat lagi dan Anda harus mereset password untuk mendapatkan kredensial baru."
        confirm-text="Ya, tutup"
        danger
        @confirm="finish"
    />
</template>
