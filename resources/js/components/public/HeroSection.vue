<script setup>
import { useAuth } from '@/composables/useAuth';
import HeroIllustration from './HeroIllustration.vue';

defineProps({
    hero: { type: Object, required: true },
});

const { user } = useAuth();
</script>

<template>
    <section id="beranda" class="hero">
        <div class="container hero__inner">
            <div class="hero__content">
                <span v-if="hero.tagline" class="eyebrow">
                    <i class="bi bi-stars"></i> {{ hero.tagline }}
                </span>

                <h1>{{ hero.title }}</h1>
                <p class="hero__subtitle">{{ hero.subtitle }}</p>

                <div class="hero__actions">
                    <RouterLink v-if="user" :to="user.dashboard_path" class="btn btn--secondary btn--lg">
                        <i class="bi bi-speedometer2"></i> Buka Dashboard
                    </RouterLink>
                    <RouterLink v-else to="/login" class="btn btn--secondary btn--lg">
                        <i class="bi bi-box-arrow-in-right"></i> Login
                    </RouterLink>

                    <RouterLink :to="{ path: '/', hash: '#tentang' }" class="btn btn--ghost btn--lg">
                        Pelajari lebih lanjut
                    </RouterLink>
                </div>
            </div>

            <div class="hero__visual">
                <img v-if="hero.image_url" :src="hero.image_url" :alt="hero.title" class="hero__image" />
                <HeroIllustration v-else />
            </div>
        </div>
    </section>
</template>
