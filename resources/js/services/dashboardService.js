import http from './http';

export const getDashboard = async () => (await http.get('/superadmin/dashboard')).data.data;

export const getTeacherDashboard = async () => (await http.get('/teacher/dashboard')).data.data;
