<script setup>
import { computed, ref } from 'vue';
import { initials } from '@/utils/format';

const props = defineProps({
    students: { type: Array, default: () => [] },
    loading: { type: Boolean, default: false },
    error: { type: String, default: '' },
    emptyText: { type: String, default: 'Belum ada student aktif. Tambahkan student di menu Manajemen Student.' },
});

const selected = defineModel({ type: Array, default: () => [] });

const query = ref('');

const filtered = computed(() => {
    const term = query.value.trim().toLowerCase();

    if (!term) {
        return props.students;
    }

    return props.students.filter((student) => `${student.name} ${student.username}`.toLowerCase().includes(term));
});

const selectable = computed(() => filtered.value.filter((student) => !student.assigned));
const totalSelectable = computed(() => props.students.filter((student) => !student.assigned).length);
const allVisibleSelected = computed(
    () => selectable.value.length > 0 && selectable.value.every((student) => selected.value.includes(student.id))
);

function toggle(id) {
    selected.value = selected.value.includes(id)
        ? selected.value.filter((item) => item !== id)
        : [...selected.value, id];
}

function toggleVisible() {
    const ids = selectable.value.map((student) => student.id);

    selected.value = allVisibleSelected.value
        ? selected.value.filter((id) => !ids.includes(id))
        : [...new Set([...selected.value, ...ids])];
}

function clear() {
    selected.value = [];
}
</script>

<template>
    <div class="picker">
        <div class="picker__bar">
            <div class="search-input">
                <i class="bi bi-search"></i>
                <input v-model="query" type="search" class="form-control" placeholder="Cari nama atau username..." aria-label="Cari student" />
            </div>

            <div class="picker__actions">
                <button type="button" class="btn btn--ghost btn--sm" :disabled="!selectable.length" @click="toggleVisible">
                    <i :class="allVisibleSelected ? 'bi bi-square' : 'bi bi-check2-square'"></i>
                    {{ allVisibleSelected ? 'Batal pilih hasil' : 'Pilih semua hasil' }}
                </button>
                <button type="button" class="btn btn--ghost btn--sm" :disabled="!selected.length" @click="clear">Kosongkan</button>
            </div>
        </div>

        <div v-if="loading" class="picker__state" role="status"><span class="spinner"></span></div>
        <p v-else-if="error" class="form-error">{{ error }}</p>
        <p v-else-if="!students.length" class="picker__state muted">{{ emptyText }}</p>

        <ul v-else class="picker__list">
            <li v-for="student in filtered" :key="student.id">
                <label class="picker__item" :class="{ 'is-disabled': student.assigned, 'is-selected': selected.includes(student.id) }">
                    <input type="checkbox" :checked="selected.includes(student.id)" :disabled="student.assigned" @change="toggle(student.id)" />
                    <span class="avatar avatar--sm">{{ initials(student.name) }}</span>
                    <span class="picker__name">
                        <strong>{{ student.name }}</strong>
                        <small>@{{ student.username }}</small>
                    </span>
                    <span v-if="student.assigned" class="badge badge--muted">Sudah mendapat paket ini</span>
                </label>
            </li>
            <li v-if="!filtered.length" class="picker__state muted">Tidak ada hasil.</li>
        </ul>

        <p class="picker__count">{{ selected.length }} dipilih dari {{ totalSelectable }} student yang dapat dipilih</p>
    </div>
</template>
