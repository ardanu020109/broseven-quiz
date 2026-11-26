<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useAuth } from '@/composables/useAuth';
import { getNotifications } from '@/services/profileService';
import { activityIcon } from '@/utils/activity';
import { timeAgo } from '@/utils/format';

const { user } = useAuth();

const open = ref(false);
const items = ref([]);
const loading = ref(false);
const seenAt = ref(0);
const root = ref(null);

const storageKey = computed(() => `notif_seen_${user.value?.id}`);

function readSeen() {
    try {
        return Number(window.localStorage.getItem(storageKey.value) ?? 0);
    } catch {
        return 0;
    }
}

function writeSeen(value) {
    try {
        window.localStorage.setItem(storageKey.value, String(value));
    } catch {
        // abaikan jika penyimpanan tidak tersedia
    }
}

const unread = computed(
    () => items.value.filter((item) => new Date(item.created_at).getTime() > seenAt.value).length
);

async function load() {
    loading.value = true;

    try {
        items.value = await getNotifications();
    } catch {
        items.value = [];
    } finally {
        loading.value = false;
    }
}

async function toggle() {
    open.value = !open.value;

    if (open.value) {
        await load();
        seenAt.value = Date.now();
        writeSeen(seenAt.value);
    }
}

function onDocumentClick(event) {
    if (root.value && !root.value.contains(event.target)) {
        open.value = false;
    }
}

function onKeydown(event) {
    if (event.key === 'Escape') {
        open.value = false;
    }
}

onMounted(() => {
    seenAt.value = readSeen();
    load();
    document.addEventListener('click', onDocumentClick);
    document.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', onDocumentClick);
    document.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <div ref="root" class="notif">
        <button type="button" class="icon-btn notif__button" :aria-expanded="open" aria-label="Notifikasi" @click="toggle">
            <i class="bi bi-bell"></i>
            <span v-if="unread > 0" class="notif__badge">{{ unread > 9 ? '9+' : unread }}</span>
        </button>

        <div v-if="open" class="notif__panel">
            <div class="notif__head">Notifikasi</div>

            <div v-if="loading && !items.length" class="notif__empty"><span class="spinner spinner--sm"></span></div>
            <div v-else-if="!items.length" class="notif__empty">Belum ada notifikasi.</div>

            <div v-else class="notif__body">
                <div class="activity-list">
                    <div v-for="item in items" :key="item.id" class="activity-item">
                        <span class="activity-item__icon"><i :class="`bi bi-${activityIcon(item.action)}`"></i></span>
                        <div class="activity-item__text">
                            {{ item.description }}
                            <div class="activity-item__meta">{{ timeAgo(item.created_at) }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
