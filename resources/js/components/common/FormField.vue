<script setup>
defineProps({
    label: { type: String, default: '' },
    forId: { type: String, default: undefined },
    error: { type: String, default: '' },
    hint: { type: String, default: '' },
    required: { type: Boolean, default: false },
});
</script>

<template>
    <div class="form-field">
        <label v-if="label" class="form-label" :for="forId">
            {{ label }} <span v-if="required" class="form-required">*</span>
        </label>
        <slot />
        <p v-if="error" class="form-error">{{ error }}</p>
        <p v-else-if="hint" class="form-hint">{{ hint }}</p>
    </div>
</template>
