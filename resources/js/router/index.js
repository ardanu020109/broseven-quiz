import { createRouter, createWebHistory } from 'vue-router';
import { useAuth } from '@/composables/useAuth';

const DashboardPlaceholder = () => import('@/pages/shared/DashboardPlaceholderPage.vue');

const routes = [
    {
        path: '/',
        name: 'home',
        component: () => import('@/pages/public/HomePage.vue'),
    },
    {
        path: '/login',
        name: 'login',
        component: () => import('@/pages/auth/LoginPage.vue'),
        meta: { guestOnly: true, title: 'Masuk' },
    },

    // ---------------- Superadmin (memakai layout dashboard) ----------------
    {
        path: '/superadmin',
        component: () => import('@/layouts/DashboardLayout.vue'),
        meta: { requiresAuth: true, roles: ['superadmin'] },
        children: [
            {
                path: '',
                name: 'superadmin.dashboard',
                component: () => import('@/pages/superadmin/DashboardPage.vue'),
                meta: { title: 'Dashboard Superadmin' },
            },
            {
                path: 'teachers',
                name: 'superadmin.teachers',
                component: () => import('@/pages/superadmin/TeachersPage.vue'),
                meta: { title: 'Manajemen Teacher' },
            },
            {
                path: 'students',
                name: 'superadmin.students',
                component: () => import('@/pages/superadmin/StudentsPage.vue'),
                meta: { title: 'Manajemen Student' },
            },
            {
                path: 'website',
                name: 'superadmin.website',
                component: () => import('@/pages/superadmin/website/WebsiteSettingsPage.vue'),
                meta: { title: 'Pengaturan Website' },
            },
            {
                path: 'account',
                name: 'superadmin.account',
                component: () => import('@/pages/shared/AccountSettingsPage.vue'),
                meta: { title: 'Pengaturan Akun' },
            },
        ],
    },

    // ---------------- Teacher & Student (layout dibuat di fase berikutnya) ----------------
    {
        path: '/teacher',
        component: () => import('@/layouts/DashboardLayout.vue'),
        meta: { requiresAuth: true, roles: ['teacher'] },
        children: [
            {
                path: '',
                name: 'teacher.dashboard',
                component: () => import('@/pages/teacher/DashboardPage.vue'),
                meta: { title: 'Dashboard Teacher' },
            },
            {
                path: 'students',
                name: 'teacher.students',
                component: () => import('@/pages/teacher/StudentsPage.vue'),
                meta: { title: 'Manajemen Student' },
            },
            {
                path: 'question-packages',
                name: 'teacher.packages',
                component: () => import('@/pages/teacher/QuestionPackagesPage.vue'),
                meta: { title: 'Paket Soal' },
            },
            {
                path: 'question-packages/:id(\\d+)',
                name: 'teacher.package',
                component: () => import('@/pages/teacher/QuestionPackageDetailPage.vue'),
                props: (route) => ({ id: Number(route.params.id) }),
                meta: { title: 'Detail Paket Soal' },
            },
            {
                path: 'question-packages',
                name: 'teacher.packages',
                component: () => import('@/pages/teacher/QuestionPackagesPage.vue'),
                meta: { title: 'Paket Soal' },
            },
            {
                path: 'question-packages/:id(\\d+)',
                name: 'teacher.package',
                component: () => import('@/pages/teacher/QuestionPackageDetailPage.vue'),
                props: (route) => ({ id: Number(route.params.id) }),
                meta: { title: 'Detail Paket Soal' },
            },
            {
                path: 'assignments',
                name: 'teacher.assignments',
                component: () => import('@/pages/teacher/AssignmentsPage.vue'),
                meta: { title: 'Assignment' },
            },
            {
                path: 'assignments/:id(\\d+)',
                name: 'teacher.assignment',
                component: () => import('@/pages/teacher/AssignmentDetailPage.vue'),
                props: (route) => ({ id: Number(route.params.id) }),
                meta: { title: 'Detail Assignment' },
            },
            {
                path: 'results',
                name: 'teacher.results',
                component: () => import('@/pages/teacher/ResultPackagesPage.vue'),
                meta: { title: 'Pemeriksaan' },
            },
            {
                path: 'results/packages/:id(\\d+)',
                name: 'teacher.results.package',
                component: () => import('@/pages/teacher/ResultPackageDetailPage.vue'),
                props: (route) => ({ id: Number(route.params.id) }),
                meta: { title: 'Hasil Paket Soal' },
            },
            {
                path: 'results/attempts/:id(\\d+)',
                name: 'teacher.results.attempt',
                component: () => import('@/pages/teacher/ResultAttemptPage.vue'),
                props: (route) => ({ id: Number(route.params.id) }),
                meta: { title: 'Detail Hasil Ujian' },
            },
            {
                path: 'account',
                name: 'teacher.account',
                component: () => import('@/pages/shared/AccountSettingsPage.vue'),
                meta: { title: 'Pengaturan Akun' },
            },
        ],
    },
    {
        path: '/student',
        component: () => import('@/layouts/StudentLayout.vue'),
        meta: { requiresAuth: true, roles: ['student'] },
        children: [
            {
                path: '',
                name: 'student.dashboard',
                component: () => import('@/pages/student/DashboardPage.vue'),
                meta: { title: 'Dashboard Student' },
            },
            {
                path: 'assignments',
                name: 'student.assignments',
                component: () => import('@/pages/student/AssignmentsPage.vue'),
                meta: { title: 'Daftar Ujian' },
            },
            {
                path: 'results',
                name: 'student.results',
                component: () => import('@/pages/student/ResultsPage.vue'),
                meta: { title: 'Riwayat dan Hasil Ujian' },
            },
            {
                path: 'results/:id(\\d+)',
                name: 'student.result',
                component: () => import('@/pages/student/ResultDetailPage.vue'),
                props: (route) => ({ id: Number(route.params.id) }),
                meta: { title: 'Hasil Ujian' },
            },
            {
                path: 'account',
                name: 'student.account',
                component: () => import('@/pages/shared/AccountSettingsPage.vue'),
                meta: { title: 'Pengaturan Akun' },
            },
        ],
    },
    {
        path: '/student/exams/:id(\\d+)',
        name: 'student.exam',
        component: () => import('@/pages/student/ExamPage.vue'),
        props: (route) => ({ id: Number(route.params.id) }),
        meta: { requiresAuth: true, roles: ['student'], title: 'Ujian' },
    },

    {
        path: '/:pathMatch(.*)*',
        name: 'not-found',
        component: () => import('@/pages/NotFoundPage.vue'),
        meta: { title: 'Halaman tidak ditemukan' },
    },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior(to, from, savedPosition) {
        if (savedPosition) {
            return savedPosition;
        }

        if (to.hash) {
            // top: offset untuk navbar sticky
            return { el: to.hash, top: 88, behavior: 'smooth' };
        }

        return { top: 0 };
    },
});

router.beforeEach(async (to) => {
    const auth = useAuth();

    await auth.init();

    const user = auth.user.value;

    if (to.meta.requiresAuth && !user) {
        return { name: 'login' };
    }

    if (to.meta.guestOnly && user) {
        return user.dashboard_path;
    }

    if (to.meta.roles && !to.meta.roles.includes(user.role)) {
        return user.dashboard_path;
    }

    return true;
});

router.afterEach((to) => {
    const base = document.documentElement.dataset.siteName || 'BroSeven! Quiz';
    document.title = to.meta.title ? `${to.meta.title} · ${base}` : base;
});

export default router;
