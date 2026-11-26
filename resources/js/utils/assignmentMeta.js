// Label dan kelas badge untuk status dan fase assignment.
export const statusMeta = {
    assigned: { label: 'Ditugaskan', css: '' },
    in_progress: { label: 'Berlangsung', css: 'badge--warning' },
    completed: { label: 'Selesai', css: 'badge--success' },
    expired: { label: 'Kedaluwarsa', css: 'badge--danger' },
};

export const phaseMeta = {
    upcoming: { label: 'Akan datang', css: 'badge--warning' },
    running: { label: 'Berjalan', css: 'badge--success' },
    ended: { label: 'Berakhir', css: 'badge--muted' },
};

export const statusOptions = Object.entries(statusMeta).map(([value, meta]) => ({ value, label: meta.label }));

export const phaseOptions = Object.entries(phaseMeta).map(([value, meta]) => ({ value, label: meta.label }));
