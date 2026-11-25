<script setup>
import { computed } from 'vue';
import { publicNavLinks } from './navLinks';

const props = defineProps({
    site: { type: Object, required: true },
    contact: { type: Object, required: true },
    social: { type: Array, default: () => [] },
    footer: { type: Object, required: true },
});

const year = new Date().getFullYear();

const hasContact = computed(
    () => props.contact.email || props.contact.whatsapp_url || props.contact.address
);
</script>

<template>
    <footer id="kontak" class="footer">
        <div class="container footer__grid">
            <div>
                <RouterLink to="/" class="brand">
                    <img v-if="site.logo_url" :src="site.logo_url" :alt="site.name" class="brand__logo" />
                    <span v-else class="brand__mark"><i class="bi bi-mortarboard-fill"></i></span>
                    <span v-if="!site.logo_url">{{ site.name }}</span>
                </RouterLink>

                <p class="footer__about">{{ site.description }}</p>

                <div v-if="social.length" class="footer__social">
                    <a
                        v-for="item in social"
                        :key="item.name"
                        :href="item.url"
                        target="_blank"
                        rel="noopener noreferrer"
                        :aria-label="item.label"
                    >
                        <i :class="`bi bi-${item.icon}`"></i>
                    </a>
                </div>
            </div>

            <div>
                <h3 class="footer__title">Menu</h3>
                <ul class="footer__list">
                    <li v-for="link in publicNavLinks" :key="link.hash">
                        <RouterLink :to="{ path: '/', hash: link.hash }">{{ link.label }}</RouterLink>
                    </li>
                    <li><RouterLink to="/login">Login</RouterLink></li>
                </ul>
            </div>

            <div v-if="hasContact">
                <h3 class="footer__title">Hubungi Kami</h3>
                <ul class="footer__list">
                    <li v-if="contact.email">
                        <i class="bi bi-envelope"></i>
                        <a :href="`mailto:${contact.email}`">{{ contact.email }}</a>
                    </li>
                    <li v-if="contact.whatsapp_url">
                        <i class="bi bi-whatsapp"></i>
                        <a :href="contact.whatsapp_url" target="_blank" rel="noopener noreferrer">
                            {{ contact.whatsapp }}
                        </a>
                    </li>
                    <li v-if="contact.address">
                        <i class="bi bi-geo-alt"></i>
                        <span>{{ contact.address }}</span>
                    </li>
                </ul>
            </div>
        </div>

        <div class="footer__bottom">
            <div class="container">
                &copy; {{ year }} {{ site.name }}.
                <span v-if="footer.text">{{ footer.text }}</span>
            </div>
        </div>
    </footer>
</template>
