<script setup>
import { computed } from 'vue';
import { useAuth } from '@/composables/useAuth';
import { menusByRole } from '@/config/navigation';

defineProps({
    site: { type: Object, required: true },
    open: { type: Boolean, default: false },
});

defineEmits(['close']);

const { user } = useAuth();

const menu = computed(() => menusByRole[user.value?.role] ?? []);
</script>

<template>
    <aside class="sidebar" :class="{ 'sidebar--open': open }" aria-label="Menu dashboard">
        <div class="sidebar__brand">
            <RouterLink :to="user?.dashboard_path ?? '/'" class="brand">
                <img v-if="site.logo_url" :src="site.logo_url" :alt="site.name" class="brand__logo" />
                <template v-else>
                    <span class="brand__mark"><i class="bi bi-mortarboard-fill"></i></span>
                    <span class="brand__name">{{ site.name }}</span>
                </template>
            </RouterLink>

            <button type="button" class="icon-btn sidebar__close" aria-label="Tutup menu" @click="$emit('close')">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <nav class="sidebar__nav">
            <p class="sidebar__heading">Menu</p>

            <RouterLink
                v-for="item in menu"
                :key="item.to"
                :to="item.to"
                class="sidebar__link"
                :active-class="item.exact ? '' : 'is-active'"
                exact-active-class="is-active"
            >
                <i :class="`bi bi-${item.icon}`"></i>
                <span>{{ item.label }}</span>
            </RouterLink>
        </nav>

        <div class="sidebar__footer">&copy; {{ new Date().getFullYear() }} {{ site.name }}</div>
    </aside>
</template>
