<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { useAuth } from '@/composables/useAuth';
import { publicNavLinks } from './navLinks';

defineProps({
    site: { type: Object, required: true },
});

const { user } = useAuth();

const open = ref(false);
const scrolled = ref(false);

function onScroll() {
    scrolled.value = window.scrollY > 8;
}

onMounted(() => {
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
});

onBeforeUnmount(() => {
    window.removeEventListener('scroll', onScroll);
});
</script>

<template>
    <header class="navbar" :class="{ 'navbar--scrolled': scrolled, 'navbar--open': open }">
        <div class="container navbar__inner">
            <RouterLink to="/" class="brand" @click="open = false">
                <img v-if="site.logo_url" :src="site.logo_url" :alt="site.name" class="brand__logo" />
                <span v-else class="brand__mark"><i class="bi bi-mortarboard-fill"></i></span>
                <span v-if="!site.logo_url" class="brand__name">{{ site.name }}</span>
            </RouterLink>

            <nav id="main-menu" class="navbar__menu" aria-label="Navigasi utama">
                <RouterLink
                    v-for="link in publicNavLinks"
                    :key="link.hash"
                    :to="{ path: '/', hash: link.hash }"
                    class="navbar__link"
                    @click="open = false"
                >
                    {{ link.label }}
                </RouterLink>
            </nav>

            <div class="navbar__actions">
                <RouterLink v-if="user" :to="user.dashboard_path" class="btn btn--primary btn--sm">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </RouterLink>
                <RouterLink v-else to="/login" class="btn btn--secondary btn--sm">
                    <i class="bi bi-box-arrow-in-right"></i> Login
                </RouterLink>

                <button
                    type="button"
                    class="navbar__toggle"
                    :aria-expanded="open"
                    aria-controls="main-menu"
                    aria-label="Buka atau tutup menu"
                    @click="open = !open"
                >
                    <i :class="open ? 'bi bi-x-lg' : 'bi bi-list'"></i>
                </button>
            </div>
        </div>
    </header>
</template>
