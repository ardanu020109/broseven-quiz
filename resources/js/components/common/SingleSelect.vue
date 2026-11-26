<script setup>
import { computed, nextTick, onBeforeUnmount, reactive, ref } from 'vue';

const props = defineProps({
    modelValue: { type: [String, Number], default: '' },
    options: { type: Array, default: () => [] },
    id: { type: String, default: undefined },
    placeholder: { type: String, default: 'Pilih...' },
    labelKey: { type: String, default: 'name' },
    valueKey: { type: String, default: 'id' },
    subKey: { type: String, default: '' },
    searchable: { type: Boolean, default: true },
    clearable: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    invalid: { type: Boolean, default: false },
    emptyText: { type: String, default: 'Tidak ada pilihan.' },
});

const emit = defineEmits(['update:modelValue']);

const trigger = ref(null);
const panel = ref(null);
const search = ref(null);
const open = ref(false);
const query = ref('');
const active = ref(0);
const pos = reactive({ top: 0, left: 0, width: 0, up: false, space: 320 });

const selected = computed(
    () => props.options.find((option) => String(option[props.valueKey]) === String(props.modelValue)) ?? null
);

const filtered = computed(() => {
    const term = query.value.trim().toLowerCase();

    if (!term) {
        return props.options;
    }

    return props.options.filter((option) => {
        const text = `${option[props.labelKey] ?? ''} ${props.subKey ? option[props.subKey] ?? '' : ''}`;
        return text.toLowerCase().includes(term);
    });
});

const panelStyle = computed(() => ({
    top: `${pos.top}px`,
    left: `${pos.left}px`,
    width: `${pos.width}px`,
    '--sselect-max': `${Math.max(120, pos.space - (props.searchable ? 56 : 8))}px`,
}));

const isSelected = (option) => String(option[props.valueKey]) === String(props.modelValue);

function place() {
    if (!trigger.value) {
        return;
    }

    const rect = trigger.value.getBoundingClientRect();
    const below = window.innerHeight - rect.bottom - 12;
    const above = rect.top - 12;

    pos.up = below < 220 && above > below;
    pos.space = Math.min(340, pos.up ? above : below);
    pos.left = rect.left;
    pos.width = rect.width;
    pos.top = pos.up ? rect.top - 6 : rect.bottom + 6;
}

function onViewportChange(event) {
    if (event?.target && panel.value?.contains(event.target)) {
        return;
    }

    place();
}

function onOutside(event) {
    if (trigger.value?.contains(event.target) || panel.value?.contains(event.target)) {
        return;
    }

    close(false);
}

function scrollActiveIntoView() {
    nextTick(() => panel.value?.querySelector('[data-active="true"]')?.scrollIntoView({ block: 'nearest' }));
}

function openPanel() {
    if (props.disabled) {
        return;
    }

    query.value = '';
    open.value = true;

    const index = filtered.value.findIndex(isSelected);
    active.value = index >= 0 ? index : 0;

    place();
    window.addEventListener('resize', onViewportChange);
    window.addEventListener('scroll', onViewportChange, true);
    document.addEventListener('mousedown', onOutside);

    nextTick(() => {
        search.value?.focus();
        scrollActiveIntoView();
    });
}

function close(focusTrigger = true) {
    open.value = false;

    window.removeEventListener('resize', onViewportChange);
    window.removeEventListener('scroll', onViewportChange, true);
    document.removeEventListener('mousedown', onOutside);

    if (focusTrigger) {
        trigger.value?.focus();
    }
}

function choose(option) {
    emit('update:modelValue', option[props.valueKey]);
    close(true);
}

function clear() {
    emit('update:modelValue', '');
    trigger.value?.focus();
}

function move(delta) {
    const total = filtered.value.length;

    if (!total) {
        return;
    }

    active.value = (active.value + delta + total) % total;
    scrollActiveIntoView();
}

function onKeydown(event) {
    if (!open.value) {
        if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(event.key)) {
            event.preventDefault();
            openPanel();
        }

        return;
    }

    switch (event.key) {
        case 'ArrowDown':
            event.preventDefault();
            move(1);
            break;
        case 'ArrowUp':
            event.preventDefault();
            move(-1);
            break;
        case 'Home':
            if (!props.searchable) {
                event.preventDefault();
                active.value = 0;
                scrollActiveIntoView();
            }
            break;
        case 'End':
            if (!props.searchable) {
                event.preventDefault();
                active.value = Math.max(0, filtered.value.length - 1);
                scrollActiveIntoView();
            }
            break;
        case 'Enter':
            event.preventDefault();
            if (filtered.value[active.value]) {
                choose(filtered.value[active.value]);
            }
            break;
        case ' ':
            if (!props.searchable) {
                event.preventDefault();
                if (filtered.value[active.value]) {
                    choose(filtered.value[active.value]);
                }
            }
            break;
        case 'Escape':
            // Cegah modal ikut tertutup.
            event.preventDefault();
            event.stopPropagation();
            close(true);
            break;
        case 'Tab':
            close(false);
            break;
    }
}

onBeforeUnmount(() => close(false));
</script>

<template>
    <div
        class="sselect"
        :class="{
            'is-open': open,
            'is-invalid': invalid,
            'is-disabled': disabled,
            'sselect--clearable': clearable && selected && !disabled,
        }"
    >
        <button
            :id="id"
            ref="trigger"
            type="button"
            class="sselect__trigger"
            :disabled="disabled"
            aria-haspopup="listbox"
            :aria-expanded="open"
            @click="open ? close(true) : openPanel()"
            @keydown="onKeydown"
        >
            <span class="sselect__value" :class="{ 'is-placeholder': !selected }">
                {{ selected ? selected[labelKey] : placeholder }}
            </span>
            <i class="bi bi-chevron-down sselect__chevron"></i>
        </button>

        <button v-if="clearable && selected && !disabled" type="button" class="sselect__clear" aria-label="Hapus pilihan" @click="clear">
            <i class="bi bi-x-lg"></i>
        </button>

        <Teleport to="body">
            <div v-if="open" ref="panel" class="sselect__panel" :class="{ 'is-up': pos.up }" :style="panelStyle">
                <div v-if="searchable" class="sselect__search">
                    <i class="bi bi-search"></i>
                    <input
                        ref="search"
                        v-model="query"
                        type="text"
                        placeholder="Cari..."
                        aria-label="Cari pilihan"
                        autocomplete="off"
                        @keydown="onKeydown"
                        @input="active = 0"
                    />
                </div>

                <ul class="sselect__list" role="listbox">
                    <li
                        v-for="(option, index) in filtered"
                        :key="option[valueKey]"
                        role="option"
                        class="sselect__option"
                        :class="{ 'is-selected': isSelected(option), 'is-active': index === active }"
                        :aria-selected="isSelected(option)"
                        :data-active="index === active"
                        @mousedown.prevent
                        @mousemove="active = index"
                        @click="choose(option)"
                    >
                        <span class="sselect__label">
                            {{ option[labelKey] }}
                            <small v-if="subKey && option[subKey]">@{{ option[subKey] }}</small>
                        </span>
                        <i v-if="isSelected(option)" class="bi bi-check2"></i>
                    </li>
                    <li v-if="!filtered.length" class="sselect__empty">{{ emptyText }}</li>
                </ul>
            </div>
        </Teleport>
    </div>
</template>
