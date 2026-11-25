// Menu sidebar per role. Menu baru ditambahkan di fase berikutnya.
export const menusByRole = {
    superadmin: [
        { label: 'Dashboard', icon: 'speedometer2', to: '/superadmin', exact: true },
        { label: 'Pengaturan Website', icon: 'sliders', to: '/superadmin/website' },
    ],
    teacher: [],
    student: [],
};
