<script setup>
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { toLocalInput } from '@/utils/format';

/**
 * Input tanggal/waktu berformat Indonesia: dd/mm/yyyy HH:mm (24 jam).
 * Nilai v-model: 'YYYY-MM-DDTHH:mm' (atau 'YYYY-MM-DD' jika with-time=false), zona WITA.
 */
const props = defineProps({
    modelValue: { type: String, default: '' },
    id: { type: String, default: undefined },
    withTime: { type: Boolean, default: true },
    defaultTime: { type: String, default: '00:00' },
    clearable: { type: Boolean, default: true },
    disabled: { type: Boolean, default: false },
    invalid: { type: Boolean, default: false },
    placeholder: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);

const MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const WEEKDAYS = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

const root = ref(null);
const control = ref(null);
const input = ref(null);
const panel = ref(null);
const open = ref(false);
const text = ref('');
const problem = ref('');
const hourText = ref('00');
const minuteText = ref('00');
const timeEditing = ref(false);
const view = reactive({ year: 2026, month: 0 });
const pos = reactive({ top: 0, left: 0, up: false, space: 400 });

const pad = (value, length = 2) => String(value).padStart(length, '0');
const daysIn = (year, month) => new Date(year, month + 1, 0).getDate();
const digitsNeeded = computed(() => (props.withTime ? 12 : 8));

function parseModel(value) {
    const match = /^(\d{4})-(\d{2})-(\d{2})(?:T(\d{2}):(\d{2}))?/.exec(value ?? '');

    if (!match) {
        return null;
    }

    return {
        year: Number(match[1]),
        month: Number(match[2]) - 1,
        day: Number(match[3]),
        hour: match[4] !== undefined ? Number(match[4]) : 0,
        minute: match[5] !== undefined ? Number(match[5]) : 0,
    };
}

function toModel(p) {
    const date = `${pad(p.year, 4)}-${pad(p.month + 1)}-${pad(p.day)}`;

    return props.withTime ? `${date}T${pad(p.hour)}:${pad(p.minute)}` : date;
}

function toText(p) {
    const date = `${pad(p.day)}/${pad(p.month + 1)}/${pad(p.year, 4)}`;

    return props.withTime ? `${date} ${pad(p.hour)}:${pad(p.minute)}` : date;
}

function defaultTime() {
    const [hour, minute] = String(props.defaultTime).split(':').map(Number);

    return { hour: Number.isFinite(hour) ? hour : 0, minute: Number.isFinite(minute) ? minute : 0 };
}

// Tanggal "hari ini" menurut WITA (zona waktu aplikasi), bukan zona browser.
const nowParts = () => parseModel(toLocalInput(new Date().toISOString()));
const todayWithDefaultTime = () => ({ ...nowParts(), ...defaultTime() });

const today = ref(nowParts());
const parsed = computed(() => parseModel(props.modelValue));

function syncTime() {
    const p = parsed.value ?? todayWithDefaultTime();

    hourText.value = pad(p.hour);
    minuteText.value = pad(p.minute);
}

watch(
    () => props.modelValue,
    () => {
        text.value = parsed.value ? toText(parsed.value) : '';
        problem.value = '';

        if (!timeEditing.value) {
            syncTime();
        }
    },
    { immediate: true }
);

// ---------- Mengetik ----------
function maskDigits(digits) {
    let out = digits.slice(0, 2);

    if (digits.length > 2) out += `/${digits.slice(2, 4)}`;
    if (digits.length > 4) out += `/${digits.slice(4, 8)}`;
    if (props.withTime && digits.length > 8) out += ` ${digits.slice(8, 10)}`;
    if (props.withTime && digits.length > 10) out += `:${digits.slice(10, 12)}`;

    return out;
}

function parseText(value) {
    const digits = value.replace(/\D/g, '');

    if (digits.length !== digitsNeeded.value) {
        return null;
    }

    const day = Number(digits.slice(0, 2));
    const month = Number(digits.slice(2, 4)) - 1;
    const year = Number(digits.slice(4, 8));
    const hour = props.withTime ? Number(digits.slice(8, 10)) : 0;
    const minute = props.withTime ? Number(digits.slice(10, 12)) : 0;

    if (year < 1900 || year > 2100 || month < 0 || month > 11 || day < 1 || day > daysIn(year, month) || hour > 23 || minute > 59) {
        return null;
    }

    return { year, month, day, hour, minute };
}

function onInput(event) {
    const digits = event.target.value.replace(/\D/g, '').slice(0, digitsNeeded.value);

    text.value = maskDigits(digits);
    event.target.value = text.value;
    problem.value = '';

    if (digits.length === 0) {
        if (props.modelValue !== '') {
            emit('update:modelValue', '');
        }

        return;
    }

    if (digits.length === digitsNeeded.value) {
        const p = parseText(text.value);

        if (p) {
            emit('update:modelValue', toModel(p));
            view.year = p.year;
            view.month = p.month;
        } else {
            problem.value = 'Tanggal atau waktu tidak valid.';
        }
    }
}

// Dipanggil saat kolom ditinggalkan atau Enter: teks yang tidak lengkap dikembalikan ke nilai terakhir.
function commit() {
    const raw = text.value.trim();

    if (raw === '') {
        if (props.modelValue !== '') {
            emit('update:modelValue', '');
        }

        return;
    }

    const p = parseText(raw);

    if (p) {
        const value = toModel(p);

        if (value !== props.modelValue) {
            emit('update:modelValue', value);
        }

        text.value = toText(p);
        problem.value = '';

        return;
    }

    if (!problem.value) {
        problem.value = `Format lengkap: ${props.withTime ? 'dd/mm/yyyy HH:mm' : 'dd/mm/yyyy'}.`;
    }

    text.value = parsed.value ? toText(parsed.value) : '';
}

function onInputKeydown(event) {
    if (event.key === 'Enter') {
        commit();

        if (open.value) {
            event.preventDefault();
            close(false);
        }

        return;
    }

    if (event.key === 'ArrowDown' && !open.value) {
        event.preventDefault();
        openPanel();

        return;
    }

    if (event.key === 'Escape' && open.value) {
        // Cegah modal ikut tertutup.
        event.preventDefault();
        event.stopPropagation();
        close(true);

        return;
    }

    if (event.key === 'Tab' && open.value) {
        close(false);
    }
}

// ---------- Kalender ----------
const cells = computed(() => {
    const first = new Date(view.year, view.month, 1);
    const offset = (first.getDay() + 6) % 7; // minggu dimulai Senin
    const total = daysIn(view.year, view.month);
    const prevTotal = daysIn(view.year, view.month - 1);
    const list = [];

    for (let i = 0; i < 42; i++) {
        const dayIndex = i - offset + 1;
        let y = view.year;
        let m = view.month;
        let d = dayIndex;
        let outside = false;

        if (dayIndex < 1) {
            m -= 1;
            d = prevTotal + dayIndex;
            outside = true;
        } else if (dayIndex > total) {
            m += 1;
            d = dayIndex - total;
            outside = true;
        }

        if (m < 0) {
            m = 11;
            y -= 1;
        } else if (m > 11) {
            m = 0;
            y += 1;
        }

        list.push({ y, m, d, outside, key: `${y}-${m}-${d}` });
    }

    return list;
});

const isSelected = (cell) =>
    Boolean(parsed.value && parsed.value.year === cell.y && parsed.value.month === cell.m && parsed.value.day === cell.d);

const isToday = (cell) =>
    Boolean(today.value && today.value.year === cell.y && today.value.month === cell.m && today.value.day === cell.d);

function shift(delta) {
    const date = new Date(view.year, view.month + delta, 1);

    view.year = date.getFullYear();
    view.month = date.getMonth();
}

function setValue(p) {
    emit('update:modelValue', toModel(p));
}

function pick(cell) {
    const base = parsed.value ?? defaultTime();

    setValue({ year: cell.y, month: cell.m, day: cell.d, hour: base.hour, minute: base.minute });
    view.year = cell.y;
    view.month = cell.m;

    if (!props.withTime) {
        close(true);
    }
}

function goToday() {
    const now = nowParts();
    const base = parsed.value ?? defaultTime();

    today.value = now;
    setValue({ year: now.year, month: now.month, day: now.day, hour: base.hour, minute: base.minute });
    view.year = now.year;
    view.month = now.month;
}

function clearValue() {
    emit('update:modelValue', '');
    close(true);
}

// ---------- Jam dan menit ----------
function applyTime(kind, value) {
    const base = parsed.value ?? todayWithDefaultTime();

    setValue({ ...base, [kind]: value });
}

function onTime(kind, event) {
    const digits = event.target.value.replace(/\D/g, '').slice(0, 2);

    event.target.value = digits;

    if (kind === 'hour') {
        hourText.value = digits;
    } else {
        minuteText.value = digits;
    }

    if (digits !== '') {
        applyTime(kind, Math.min(kind === 'hour' ? 23 : 59, Number(digits)));
    }
}

function onTimeKey(kind, event) {
    if (event.key !== 'ArrowUp' && event.key !== 'ArrowDown') {
        return;
    }

    event.preventDefault();

    const base = parsed.value ?? todayWithDefaultTime();
    const size = kind === 'hour' ? 24 : 60;
    const next = (base[kind] + (event.key === 'ArrowUp' ? 1 : -1) + size) % size;

    if (kind === 'hour') {
        hourText.value = pad(next);
    } else {
        minuteText.value = pad(next);
    }

    applyTime(kind, next);
}

function onTimeFocus(event) {
    timeEditing.value = true;
    event.target.select();
}

function onTimeBlur() {
    timeEditing.value = false;
    syncTime();
}

// ---------- Panel ----------
const panelStyle = computed(() => ({
    top: `${pos.top}px`,
    left: `${pos.left}px`,
    maxHeight: `${pos.space}px`,
}));

function place() {
    if (!control.value) {
        return;
    }

    const rect = control.value.getBoundingClientRect();
    const width = Math.min(300, window.innerWidth - 16);
    const need = props.withTime ? 430 : 370;
    const below = window.innerHeight - rect.bottom - 12;
    const above = rect.top - 12;

    pos.up = below < need && above > below;
    pos.space = Math.max(240, Math.min(need, pos.up ? above : below));
    pos.left = Math.max(8, Math.min(rect.left, window.innerWidth - width - 8));
    pos.top = pos.up ? rect.top - 6 : rect.bottom + 6;
}

function onViewport(event) {
    if (event?.target && panel.value?.contains(event.target)) {
        return;
    }

    place();
}

function onOutside(event) {
    if (root.value?.contains(event.target) || panel.value?.contains(event.target)) {
        return;
    }

    close(false);
}

function openPanel() {
    if (props.disabled) {
        return;
    }

    const base = parsed.value ?? nowParts();

    today.value = nowParts();
    view.year = base.year;
    view.month = base.month;
    problem.value = '';
    syncTime();

    open.value = true;
    place();

    window.addEventListener('resize', onViewport);
    window.addEventListener('scroll', onViewport, true);
    document.addEventListener('mousedown', onOutside);
}

function close(focusInput = true) {
    open.value = false;

    window.removeEventListener('resize', onViewport);
    window.removeEventListener('scroll', onViewport, true);
    document.removeEventListener('mousedown', onOutside);

    if (focusInput) {
        input.value?.focus();
    }
}

function onPanelKeydown(event) {
    if (event.key === 'Escape') {
        event.preventDefault();
        event.stopPropagation();
        close(true);
    }
}

onBeforeUnmount(() => close(false));
</script>

<template>
    <div ref="root" class="dtinput" :class="{ 'is-open': open, 'is-invalid': invalid || problem !== '', 'is-disabled': disabled }">
        <div ref="control" class="dtinput__control">
            <input
                :id="id"
                ref="input"
                type="text"
                inputmode="numeric"
                autocomplete="off"
                class="form-control dtinput__input"
                :value="text"
                :placeholder="placeholder || (withTime ? 'dd/mm/yyyy HH:mm' : 'dd/mm/yyyy')"
                :disabled="disabled"
                :aria-invalid="invalid || problem !== ''"
                @input="onInput"
                @blur="commit"
                @keydown="onInputKeydown"
            />
            <button type="button" class="dtinput__toggle" :disabled="disabled" aria-label="Buka kalender" :aria-expanded="open" @click="open ? close(true) : openPanel()">
                <i class="bi bi-calendar-event"></i>
            </button>
        </div>

        <p v-if="problem" class="form-error">{{ problem }}</p>

        <Teleport to="body">
            <div v-if="open" ref="panel" class="dtpanel" :class="{ 'is-up': pos.up }" :style="panelStyle" role="dialog" aria-label="Pilih tanggal" @keydown="onPanelKeydown">
                <div class="dtpanel__head">
                    <button type="button" class="icon-btn" aria-label="Tahun sebelumnya" @mousedown.prevent @click="shift(-12)"><i class="bi bi-chevron-double-left"></i></button>
                    <button type="button" class="icon-btn" aria-label="Bulan sebelumnya" @mousedown.prevent @click="shift(-1)"><i class="bi bi-chevron-left"></i></button>
                    <strong class="dtpanel__title">{{ MONTHS[view.month] }} {{ view.year }}</strong>
                    <button type="button" class="icon-btn" aria-label="Bulan berikutnya" @mousedown.prevent @click="shift(1)"><i class="bi bi-chevron-right"></i></button>
                    <button type="button" class="icon-btn" aria-label="Tahun berikutnya" @mousedown.prevent @click="shift(12)"><i class="bi bi-chevron-double-right"></i></button>
                </div>

                <div class="dtpanel__grid">
                    <span v-for="name in WEEKDAYS" :key="name" class="dtpanel__weekday">{{ name }}</span>
                    <button
                        v-for="cell in cells"
                        :key="cell.key"
                        type="button"
                        class="dtpanel__day"
                        :class="{ 'is-outside': cell.outside, 'is-selected': isSelected(cell), 'is-today': isToday(cell) }"
                        :aria-pressed="isSelected(cell)"
                        @mousedown.prevent
                        @click="pick(cell)"
                    >
                        {{ cell.d }}
                    </button>
                </div>

                <div v-if="withTime" class="dtpanel__time">
                    <i class="bi bi-clock"></i>
                    <input
                        class="form-control"
                        inputmode="numeric"
                        maxlength="2"
                        aria-label="Jam"
                        :value="hourText"
                        @focus="onTimeFocus"
                        @blur="onTimeBlur"
                        @input="onTime('hour', $event)"
                        @keydown="onTimeKey('hour', $event)"
                    />
                    <span>:</span>
                    <input
                        class="form-control"
                        inputmode="numeric"
                        maxlength="2"
                        aria-label="Menit"
                        :value="minuteText"
                        @focus="onTimeFocus"
                        @blur="onTimeBlur"
                        @input="onTime('minute', $event)"
                        @keydown="onTimeKey('minute', $event)"
                    />
                    <small class="muted">WITA, 24 jam</small>
                </div>

                <div class="dtpanel__actions">
                    <button type="button" class="btn btn--ghost btn--sm" @mousedown.prevent @click="goToday">Hari ini</button>
                    <button v-if="clearable" type="button" class="btn btn--ghost btn--sm" @mousedown.prevent @click="clearValue">Hapus</button>
                    <button type="button" class="btn btn--primary btn--sm" @mousedown.prevent @click="close(true)">Selesai</button>
                </div>
            </div>
        </Teleport>
    </div>
</template>
