import http from './http';

// segment: 'teachers' | 'students'
export function accountApi(segment, scope = 'superadmin') {
    const base = `/${scope}/${segment}`;

    return {
        list: async (params) => (await http.get(base, { params })).data,
        show: async (id) => (await http.get(`${base}/${id}`)).data.data,
        create: async (payload) => (await http.post(base, payload)).data,
        update: async (id, payload) => (await http.put(`${base}/${id}`, payload)).data,
        setStatus: async (id, isActive) =>
            (await http.patch(`${base}/${id}/status`, { is_active: isActive })).data,
        resetPassword: async (id) => (await http.post(`${base}/${id}/reset-password`)).data,
        destroy: async (id, payload) => (await http.delete(`${base}/${id}`, { data: payload })).data,

        previewImport: async (file) => {
            const form = new FormData();
            form.append('file', file);

            return (await http.post(`${base}/import/preview`, form)).data.data;
        },
        importFile: async (file, teacherId) => {
            const form = new FormData();
            form.append('file', file);

            if (teacherId) {
                form.append('teacher_id', teacherId);
            }

            return (await http.post(`${base}/import`, form)).data;
        },
        template: () => http.get(`${base}/import/template`, { responseType: 'blob' }),
        exportFile: (params) => http.get(`${base}/export`, { params, responseType: 'blob' }),
    };
}

export const getTeacherOptions = async () =>
    (await http.get('/superadmin/teachers/options')).data.data;

export const assignTeacher = async (ids, teacherId) =>
    (await http.post('/superadmin/students/assign-teacher', { ids, teacher_id: teacherId })).data;

export const downloadCredentials = (token) =>
    http.get(`/credentials/${token}/download`, { responseType: 'blob' });

export const discardCredentials = (token) =>
    http.delete(`/credentials/${token}`, { skipAuthRedirect: true });
