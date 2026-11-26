<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuth } from '@/composables/useAuth';
import { accountPaths } from '@/config/navigation';
import { initials } from '@/utils/format';
import NotificationBell from './NotificationBell.vue';

defineEmits(['toggle-sidebar']);

const router = useRouter();
const { user, logout } = useAuth();

const open = ref(false);
const root = ref(null);

const userInitials = computed(() => initials(user.value?.name));
const accountPath = computed(() => accountPaths[user.value?.role] ?? null);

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
    document.addEventListener('click', onDocumentClick);
    document.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', onDocumentClick);
    document.removeEventListener('keydown', onKeydown);
});

async function handleLogout() {
    open.value = false;
    await logout();
    await router.push({ name: 'login' });
}
</script>

<template>
    <header class="topbar">
        <div class="topbar__left">
            <button type="button" class="icon-btn topbar__menu-btn" aria-label="Buka menu" @click="$emit('toggle-sidebar')">
                <i class="bi bi-list"></i>
            </button>
            <span class="topbar__role">Panel {{ user?.role_label }}</span>
        </div>

        <div class="topbar__right">
            <NotificationBell />

            <div ref="root" class="profile">
                <button type="button" class="profile__button" :aria-expanded="open" aria-haspopup="menu" @click="open = !open">
                    <span class="avatar">
                        <img v-if="user?.profile_photo_url" :src="user.profile_photo_url" :alt="user.name" />
                        <template v-else>{{ userInitials }}</template>
                    </span>
                    <span class="profile__name">{{ user?.name }}</span>
                    <i class="bi bi-chevron-down"></i>
                </button>

                <div v-if="open" class="profile__menu" role="menu">
                    <div class="profile__info">
                        <strong>{{ user?.name }}</strong>
                        <small>@{{ user?.username }} · {{ user?.role_label }}</small>
                    </div>

                    <RouterLink v-if="accountPath" :to="accountPath" class="profile__item" role="menuitem" @click="open = false">
                        <i class="bi bi-person-gear"></i> Pengaturan akun
                    </RouterLink>
                    <RouterLink to="/" class="profile__item" role="menuitem" @click="open = false">
                        <i class="bi bi-house"></i> Lihat website
                    </RouterLink>
                    <button type="button" class="profile__item profile__item--danger" role="menuitem" @click="handleLogout">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </button>
                </div>
            </div>
        </div>
    </header>
</template>
