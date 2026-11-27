// Menu sidebar per role. Menu teacher bertambah di Fase 7 sampai 10, menu student di Fase 11.
export const menusByRole = {
    superadmin: [
        { label: 'Dashboard', icon: 'speedometer2', to: '/superadmin', exact: true },
        { label: 'Manajemen Teacher', icon: 'person-workspace', to: '/superadmin/teachers' },
        { label: 'Manajemen Student', icon: 'mortarboard', to: '/superadmin/students' },
        { label: 'Pengaturan Website', icon: 'sliders', to: '/superadmin/website' },
        { label: 'Pengaturan Akun', icon: 'person-gear', to: '/superadmin/account' },
    ],
    teacher: [
        { label: 'Dashboard', icon: 'speedometer2', to: '/teacher', exact: true },
        { label: 'Paket Soal', icon: 'journal-text', to: '/teacher/question-packages' },
        { label: 'Assignment', icon: 'send', to: '/teacher/assignments' },
        { label: 'Pemeriksaan', icon: 'clipboard-check', to: '/teacher/results' },
        { label: 'Manajemen Student', icon: 'mortarboard', to: '/teacher/students' },
        { label: 'Pengaturan Akun', icon: 'person-gear', to: '/teacher/account' },
    ],
    student: [],
};

// Halaman pengaturan akun per role (diisi saat halamannya tersedia).
export const accountPaths = {
    superadmin: '/superadmin/account',
    teacher: '/teacher/account',
    student: '/student/account',
};

// Navigasi atas untuk layout Student.
export const studentNav = [
    { label: 'Dashboard', icon: 'house-door', to: '/student', exact: true },
    { label: 'Daftar Ujian', icon: 'journal-check', to: '/student/assignments' },
    { label: 'Riwayat & Hasil', icon: 'clipboard-data', to: '/student/results' },
];
