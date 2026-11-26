const TIMEZONE = 'Asia/Makassar';

const dateTime = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short',
    timeZone: TIMEZONE,
});
const dateOnly = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeZone: TIMEZONE });
const weekday = new Intl.DateTimeFormat('id-ID', { weekday: 'short', timeZone: TIMEZONE });

export const formatDateTime = (iso) => (iso ? dateTime.format(new Date(iso)) : '-');

export const formatDate = (iso) => (iso ? dateOnly.format(new Date(iso)) : '-');

// date: 'YYYY-MM-DD' (tanggal menurut zona waktu tampilan)
export const formatWeekday = (date) => weekday.format(new Date(`${date}T12:00:00+08:00`));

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
