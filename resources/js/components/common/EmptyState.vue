<script setup>
defineProps({
    icon: { type: String, default: 'inbox' },
    title: { type: String, required: true },
    text: { type: String, default: '' },
});
</script>

<template>
    <div class="empty-state">
        <i :class="`bi bi-${icon}`"></i>
        <h3>{{ title }}</h3>
        <p v-if="text">{{ text }}</p>
        <slot />
    </div>
</template>
