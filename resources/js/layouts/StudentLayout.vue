<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import NotificationBell from '@/components/layout/NotificationBell.vue';
import { useAuth } from '@/composables/useAuth';
import { useSite } from '@/composables/useSite';
import { accountPaths, studentNav } from '@/config/navigation';
import { initials } from '@/utils/format';

const route = useRoute();
const router = useRouter();
const { user, logout } = useAuth();
const { data, load } = useSite();

const navOpen = ref(false);
const menuOpen = ref(false);
const profileRoot = ref(null);

const site = computed(() => data.value?.site ?? { name: 'BroSeven! Quiz', logo_url: null });
const userInitials = computed(() => initials(user.value?.name));
const accountPath = computed(() => accountPaths[user.value?.role] ?? null);

onMounted(() => {
    load();
    document.addEventListener('click', onDocumentClick);
    document.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', onDocumentClick);
    document.removeEventListener('keydown', onKeydown);
});

watch(
    () => route.fullPath,
    () => {
        navOpen.value = false;
        menuOpen.value = false;
    }
);

function onDocumentClick(event) {
    if (profileRoot.value && !profileRoot.value.contains(event.target)) {
        menuOpen.value = false;
    }
}

function onKeydown(event) {
    if (event.key === 'Escape') {
        menuOpen.value = false;
        navOpen.value = false;
    }
}

async function handleLogout() {
    menuOpen.value = false;
    await logout();
    await router.push({ name: 'login' });
}
</script>

<template>
    <div class="slayout">
        <header class="sheader">
            <div class="container sheader__inner">
                <RouterLink to="/student" class="brand">
                    <img v-if="site.logo_url" :src="site.logo_url" :alt="site.name" class="brand__logo" />
                    <template v-else>
                        <span class="brand__mark"><i class="bi bi-mortarboard-fill"></i></span>
                        <span class="brand__name">{{ site.name }}</span>
                    </template>
                </RouterLink>

                <nav class="sheader__nav" :class="{ 'is-open': navOpen }" aria-label="Navigasi student">
                    <RouterLink
                        v-for="item in studentNav"
                        :key="item.to"
                        :to="item.to"
                        class="snav__link"
                        :active-class="item.exact ? '' : 'is-active'"
                        exact-active-class="is-active"
                    >
                        <i :class="`bi bi-${item.icon}`"></i> {{ item.label }}
                    </RouterLink>
                </nav>

                <div class="sheader__right">
                    <NotificationBell />

                    <div ref="profileRoot" class="profile">
                        <button type="button" class="profile__button" :aria-expanded="menuOpen" aria-haspopup="menu" @click="menuOpen = !menuOpen">
                            <span class="avatar">
                                <img v-if="user?.profile_photo_url" :src="user.profile_photo_url" :alt="user.name" />
                                <template v-else>{{ userInitials }}</template>
                            </span>
                            <span class="profile__name">{{ user?.name }}</span>
                            <i class="bi bi-chevron-down"></i>
                        </button>

                        <div v-if="menuOpen" class="profile__menu" role="menu">
                            <div class="profile__info">
                                <strong>{{ user?.name }}</strong>
                                <small>@{{ user?.username }} · {{ user?.role_label }}</small>
                            </div>
                            <RouterLink v-if="accountPath" :to="accountPath" class="profile__item" role="menuitem">
                                <i class="bi bi-person-gear"></i> Pengaturan akun
                            </RouterLink>
                            <RouterLink to="/" class="profile__item" role="menuitem">
                                <i class="bi bi-house"></i> Lihat website
                            </RouterLink>
                            <button type="button" class="profile__item profile__item--danger" role="menuitem" @click="handleLogout">
                                <i class="bi bi-box-arrow-right"></i> Logout
                            </button>
                        </div>
                    </div>

                    <button type="button" class="sheader__toggle" :aria-expanded="navOpen" aria-label="Buka atau tutup menu" @click="navOpen = !navOpen">
                        <i :class="navOpen ? 'bi bi-x-lg' : 'bi bi-list'"></i>
                    </button>
                </div>
            </div>
        </header>

        <main class="slayout__main">
            <div class="container">
                <RouterView />
            </div>
        </main>

        <footer class="slayout__footer">&copy; {{ new Date().getFullYear() }} {{ site.name }}</footer>
    </div>
</template>
