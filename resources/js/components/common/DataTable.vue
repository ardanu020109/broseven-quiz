<script setup>
import { computed } from 'vue';

const props = defineProps({
    columns: { type: Array, required: true },
    rows: { type: Array, default: () => [] },
    rowKey: { type: String, default: 'id' },
    loading: { type: Boolean, default: false },
    error: { type: String, default: '' },
    selectable: { type: Boolean, default: false },
    sortBy: { type: String, default: '' },
    sortDir: { type: String, default: 'asc' },
});

const emit = defineEmits(['sort', 'retry']);

const selected = defineModel('selected', { type: Array, default: () => [] });

const colspan = computed(() => props.columns.length + (props.selectable ? 1 : 0));

const allSelected = computed(
    () => props.rows.length > 0 && props.rows.every((row) => selected.value.includes(row[props.rowKey]))
);

function toggleAll(event) {
    const ids = props.rows.map((row) => row[props.rowKey]);

    selected.value = event.target.checked
        ? [...new Set([...selected.value, ...ids])]
        : selected.value.filter((id) => !ids.includes(id));
}

function toggleRow(id) {
    selected.value = selected.value.includes(id)
        ? selected.value.filter((item) => item !== id)
        : [...selected.value, id];
}

function ariaSort(column) {
    if (!column.sortable) {
        return undefined;
    }

    if (props.sortBy !== column.key) {
        return 'none';
    }

    return props.sortDir === 'asc' ? 'ascending' : 'descending';
}

function sortIcon(key) {
    if (props.sortBy !== key) {
        return 'bi bi-arrow-down-up';
    }

    return props.sortDir === 'asc' ? 'bi bi-sort-up is-on' : 'bi bi-sort-down is-on';
}
</script>

<template>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th v-if="selectable" class="table__check">
                        <input type="checkbox" :checked="allSelected" aria-label="Pilih semua pada halaman ini" @change="toggleAll" />
                    </th>
                    <th v-for="column in columns" :key="column.key" :class="column.class" :aria-sort="ariaSort(column)">
                        <button v-if="column.sortable" type="button" class="table__sort" @click="emit('sort', column.key)">
                            {{ column.label }}
                            <i :class="sortIcon(column.key)"></i>
                        </button>
                        <template v-else>{{ column.label }}</template>
                    </th>
                </tr>
            </thead>

            <tbody>
                <template v-if="loading">
                    <tr v-for="n in 5" :key="`skeleton-${n}`">
                        <td v-for="i in colspan" :key="i"><span class="skeleton"></span></td>
                    </tr>
                </template>

                <tr v-else-if="error">
                    <td :colspan="colspan">
                        <div class="table__message" role="alert">
                            <p>{{ error }}</p>
                            <button type="button" class="btn btn--primary btn--sm" @click="emit('retry')">
                                <i class="bi bi-arrow-clockwise"></i> Coba lagi
                            </button>
                        </div>
                    </td>
                </tr>

                <tr v-else-if="!rows.length">
                    <td :colspan="colspan">
                        <slot name="empty">
                            <div class="table__message">Tidak ada data.</div>
                        </slot>
                    </td>
                </tr>

                <template v-else>
                    <tr v-for="row in rows" :key="row[rowKey]" :class="{ 'is-selected': selected.includes(row[rowKey]) }">
                        <td v-if="selectable" class="table__check">
                            <input
                                type="checkbox"
                                :checked="selected.includes(row[rowKey])"
                                :aria-label="`Pilih ${row.name ?? row[rowKey]}`"
                                @change="toggleRow(row[rowKey])"
                            />
                        </td>
                        <td v-for="column in columns" :key="column.key" :class="column.class">
                            <slot :name="`cell-${column.key}`" :row="row" :value="row[column.key]">
                                {{ row[column.key] }}
                            </slot>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
</template>
