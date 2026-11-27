// Label status assignment dari sisi student.
export const studentStatusMeta = {
    assigned: { label: 'Belum dikerjakan', css: '' },
    in_progress: { label: 'Sedang berlangsung', css: 'badge--warning' },
    completed: { label: 'Selesai', css: 'badge--success' },
    expired: { label: 'Kedaluwarsa', css: 'badge--danger' },
};

export const studentStatusOptions = Object.entries(studentStatusMeta).map(([value, meta]) => ({
    value,
    label: meta.label,
}));

// Detik -> "mm:ss" atau "hh:mm:ss"
export function formatClock(totalSeconds) {
    const total = Math.max(0, Math.floor(totalSeconds));
    const hours = Math.floor(total / 3600);
    const minutes = Math.floor((total % 3600) / 60);
    const seconds = total % 60;
    const pad = (n) => String(n).padStart(2, '0');

    return hours > 0 ? `${pad(hours)}:${pad(minutes)}:${pad(seconds)}` : `${pad(minutes)}:${pad(seconds)}`;
}

// Durasi (detik) -> teks ringkas, contoh: "12 mnt 30 dtk"
export function formatDuration(seconds) {
    if (seconds === null || seconds === undefined) {
        return '-';
    }

    const total = Math.max(0, Math.round(seconds));
    const hours = Math.floor(total / 3600);
    const minutes = Math.floor((total % 3600) / 60);
    const secs = total % 60;

    if (hours) return `${hours} j ${minutes} mnt`;
    if (minutes) return `${minutes} mnt ${secs} dtk`;

    return `${secs} dtk`;
}

export const submitReasonLabel = {
    manual: 'Dikumpulkan student',
    timeout: 'Waktu habis (otomatis)',
    expired: 'Dikumpulkan sistem',
};
