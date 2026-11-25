<script setup>
import { useAuth } from '@/composables/useAuth';

defineProps({
    cta: { type: Object, required: true },
});

const { user } = useAuth();
</script>

<template>
    <section class="cta-section">
        <div class="container">
            <div v-reveal class="cta">
                <h2>{{ cta.title }}</h2>
                <p>{{ cta.text }}</p>

                <RouterLink v-if="user" :to="user.dashboard_path" class="btn btn--secondary btn--lg">
                    <i class="bi bi-speedometer2"></i> Buka Dashboard
                </RouterLink>
                <RouterLink v-else to="/login" class="btn btn--secondary btn--lg">
                    <i class="bi bi-box-arrow-in-right"></i> Login Sekarang
                </RouterLink>
            </div>
        </div>
    </section>
</template>
