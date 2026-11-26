<script setup>
defineProps({
    icon: { type: String, required: true },
    label: { type: String, required: true },
    value: { type: [Number, String], default: 0 },
    hint: { type: String, default: '' },
    tone: { type: String, default: 'primary' },
    loading: { type: Boolean, default: false },
});
</script>

<template>
    <article class="stat-card" :class="`stat-card--${tone}`">
        <span class="stat-card__icon"><i :class="`bi bi-${icon}`"></i></span>
        <div>
            <span class="stat-card__label">{{ label }}</span>
            <span v-if="loading" class="skeleton" style="width: 60px; height: 28px"></span>
            <strong v-else class="stat-card__value">{{ value }}</strong>
            <span v-if="hint" class="stat-card__hint">{{ hint }}</span>
        </div>
    </article>
</template>
