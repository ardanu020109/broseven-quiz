import { computed, onBeforeUnmount, ref } from 'vue';

// State draft untuk satu gambar: gambar tersimpan di server, file baru yang dipilih,
// atau permintaan hapus. Tidak ada yang dikirim ke server sampai Superadmin mempublikasikan.
export function useImageDraft() {
    const serverUrl = ref(null);
    const file = ref(null);
    const removed = ref(false);
    const objectUrl = ref(null);

    function revoke() {
        if (objectUrl.value) {
            URL.revokeObjectURL(objectUrl.value);
            objectUrl.value = null;
        }
    }

    const url = computed(() => objectUrl.value ?? (removed.value ? null : serverUrl.value));
    const dirty = computed(() => file.value !== null || removed.value);

    function select(newFile) {
        revoke();
        file.value = newFile;
        removed.value = false;
        objectUrl.value = URL.createObjectURL(newFile);
    }

    function clear() {
        if (file.value) {
            revoke();
            file.value = null;
        } else if (serverUrl.value) {
            removed.value = true;
        }
    }

    function undo() {
        removed.value = false;
    }

    function reset(newServerUrl = null) {
        revoke();
        file.value = null;
        removed.value = false;
        serverUrl.value = newServerUrl;
    }

    onBeforeUnmount(revoke);

    return { serverUrl, file, removed, url, dirty, select, clear, undo, reset };
}
