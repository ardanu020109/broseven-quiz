const TIMEZONE = 'Asia/Makassar';

const dateTime = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short',
    timeZone: TIMEZONE,
});
const dateOnly = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeZone: TIMEZONE });
const weekday = new Intl.DateTimeFormat('id-ID', { weekday: 'short', timeZone: TIMEZONE });
const inputParts = new Intl.DateTimeFormat('en-CA', {
    timeZone: TIMEZONE,
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: 'h23',
});
const numberFormat = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });

const partsOf = (iso) => Object.fromEntries(inputParts.formatToParts(new Date(iso)).map((p) => [p.type, p.value]));

// Format Indonesia: dd/mm/yyyy HH:mm (WITA)
export const formatDateTime = (iso) => {
    if (!iso) {
        return '-';
    }

    const p = partsOf(iso);

    return `${p.day}/${p.month}/${p.year} ${p.hour}:${p.minute}`;
};

// Format Indonesia: dd/mm/yyyy (WITA)
export const formatDate = (iso) => {
    if (!iso) {
        return '-';
    }

    const p = partsOf(iso);

    return `${p.day}/${p.month}/${p.year}`;
};

export const formatNumber = (value) => numberFormat.format(Number(value ?? 0));

// date: 'YYYY-MM-DD' (tanggal menurut zona waktu tampilan)
export const formatWeekday = (date) => weekday.format(new Date(`${date}T12:00:00+08:00`));

// ISO (UTC) -> nilai <input type="datetime-local"> dalam WITA
export function toLocalInput(iso) {
    if (!iso) {
        return '';
    }

    const parts = Object.fromEntries(inputParts.formatToParts(new Date(iso)).map((p) => [p.type, p.value]));

    return `${parts.year}-${parts.month}-${parts.day}T${parts.hour}:${parts.minute}`;
}

// nilai <input type="datetime-local"> (WITA, UTC+8) -> string dengan offset untuk dikirim ke server
export const fromLocalInput = (value) => (value ? `${value}:00+08:00` : null);

export function timeAgo(iso) {
    if (!iso) {
        return '-';
    }

    const seconds = Math.max(0, Math.floor((Date.now() - new Date(iso).getTime()) / 1000));

    if (seconds < 60) return 'baru saja';

    const minutes = Math.floor(seconds / 60);
    if (minutes < 60) return `${minutes} menit lalu`;

    const hours = Math.floor(minutes / 60);
    if (hours < 24) return `${hours} jam lalu`;

    const days = Math.floor(hours / 24);
    if (days < 30) return `${days} hari lalu`;

    return formatDate(iso);
}

export function initials(name) {
    return (name ?? '?')
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((word) => word[0].toUpperCase())
        .join('');
}
