import http from './http';

export const assignmentApi = {
    packageOptions: async () => (await http.get('/teacher/assignment-options/packages')).data.data,
    studentOptions: async (packageId) =>
        (
            await http.get('/teacher/assignment-options/students', {
                params: packageId ? { question_package_id: packageId } : {},
            })
        ).data.data,

    list: async (params) => (await http.get('/teacher/assignments', { params })).data,
    show: async (id) => (await http.get(`/teacher/assignments/${id}`)).data.data,
    create: async (payload) => (await http.post('/teacher/assignments', payload)).data,
    update: async (id, payload) => (await http.put(`/teacher/assignments/${id}`, payload)).data,
    destroy: async (id) => (await http.delete(`/teacher/assignments/${id}`)).data,

    students: async (id, params) => (await http.get(`/teacher/assignments/${id}/students`, { params })).data,
    addStudents: async (id, studentIds) =>
        (await http.post(`/teacher/assignments/${id}/students`, { student_ids: studentIds })).data,
    cancelStudent: async (id, rowId) => (await http.delete(`/teacher/assignments/${id}/students/${rowId}`)).data,
};
