<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { useSite } from '@/composables/useSite';
import AppSidebar from '@/components/layout/AppSidebar.vue';
import AppNavbar from '@/components/layout/AppNavbar.vue';

const route = useRoute();
const { data, load } = useSite();

const sidebarOpen = ref(false);

const site = computed(() => data.value?.site ?? { name: 'BroSeven! Quiz', logo_url: null });

onMounted(() => load());

// Tutup sidebar (layar kecil) setiap pindah halaman.
watch(
    () => route.fullPath,
    () => {
        sidebarOpen.value = false;
    }
);
</script>

<template>
    <div class="dash-layout" :class="{ 'dash-layout--sidebar-open': sidebarOpen }">
        <AppSidebar :site="site" :open="sidebarOpen" @close="sidebarOpen = false" />
        <div class="dash-layout__backdrop" @click="sidebarOpen = false"></div>

        <div class="dash-layout__main">
            <AppNavbar @toggle-sidebar="sidebarOpen = !sidebarOpen" />
            <main class="dash-layout__content">
                <RouterView />
            </main>
        </div>
    </div>
</template>
