<script setup>
import { computed } from 'vue';
import SingleSelect from './SingleSelect.vue';

const props = defineProps({
    meta: { type: Object, default: null },
    perPageOptions: { type: Array, default: () => [10, 25, 50] },
});

const emit = defineEmits(['page', 'per-page']);

const sizeOptions = computed(() => props.perPageOptions.map((size) => ({ value: size, label: String(size) })));

const pages = computed(() => {
    if (!props.meta) {
        return [];
    }

    const current = props.meta.current_page;
    const last = props.meta.last_page;

    const numbers = [...new Set([1, last, current - 1, current, current + 1])]
        .filter((page) => page >= 1 && page <= last)
        .sort((a, b) => a - b);

    const result = [];

    numbers.forEach((page, index) => {
        if (index > 0 && page - numbers[index - 1] > 1) {
            result.push('gap');
        }

        result.push(page);
    });

    return result;
});
</script>

<template>
    <div v-if="meta" class="pagination">
        <div class="pagination__size">
            <span>Tampilkan</span>
            <SingleSelect
                class="pagination__select"
                :model-value="meta.per_page"
                :options="sizeOptions"
                label-key="label"
                value-key="value"
                :searchable="false"
                @update:model-value="emit('per-page', Number($event))"
            />
            <span v-if="meta.total">{{ meta.from }}-{{ meta.to }} dari {{ meta.total }}</span>
            <span v-else>0 data</span>
        </div>

        <nav v-if="meta.last_page > 1" class="pagination__controls" aria-label="Pagination">
            <button type="button" class="pagination__btn" :disabled="meta.current_page <= 1" aria-label="Halaman sebelumnya" @click="emit('page', meta.current_page - 1)">
                <i class="bi bi-chevron-left"></i>
            </button>

            <template v-for="(page, index) in pages" :key="`${page}-${index}`">
                <span v-if="page === 'gap'" class="pagination__gap">…</span>
                <button
                    v-else
                    type="button"
                    class="pagination__btn"
                    :class="{ 'is-active': page === meta.current_page }"
                    :aria-current="page === meta.current_page ? 'page' : undefined"
                    @click="emit('page', page)"
                >
                    {{ page }}
                </button>
            </template>

            <button type="button" class="pagination__btn" :disabled="meta.current_page >= meta.last_page" aria-label="Halaman berikutnya" @click="emit('page', meta.current_page + 1)">
                <i class="bi bi-chevron-right"></i>
            </button>
        </nav>
    </div>
</template>
