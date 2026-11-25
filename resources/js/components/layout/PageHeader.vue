<script setup>
defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
    breadcrumbs: { type: Array, default: () => [] },
});
</script>

<template>
    <div class="page-header">
        <div>
            <nav v-if="breadcrumbs.length" class="breadcrumb" aria-label="Breadcrumb">
                <template v-for="(crumb, index) in breadcrumbs" :key="index">
                    <i v-if="index > 0" class="bi bi-chevron-right"></i>
                    <RouterLink v-if="crumb.to" :to="crumb.to">{{ crumb.label }}</RouterLink>
                    <span v-else aria-current="page">{{ crumb.label }}</span>
                </template>
            </nav>

            <h1>{{ title }}</h1>
            <p v-if="subtitle" class="page-header__subtitle">{{ subtitle }}</p>
        </div>

        <div v-if="$slots.default">
            <slot />
        </div>
    </div>
</template>
