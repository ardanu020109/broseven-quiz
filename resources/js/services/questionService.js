import http from './http';

export const categoryApi = {
    list: async () => (await http.get('/teacher/question-categories')).data.data,
    create: async (name) => (await http.post('/teacher/question-categories', { name })).data,
    destroy: async (id) => (await http.delete(`/teacher/question-categories/${id}`)).data,
};

export const packageApi = {
    list: async (params) => (await http.get('/teacher/question-packages', { params })).data,
    show: async (id) => (await http.get(`/teacher/question-packages/${id}`)).data.data,
    create: async (payload) => (await http.post('/teacher/question-packages', payload)).data,
    update: async (id, payload) => (await http.put(`/teacher/question-packages/${id}`, payload)).data,
    setStatus: async (id, isActive) =>
        (await http.patch(`/teacher/question-packages/${id}/status`, { is_active: isActive })).data,
    destroy: async (id) => (await http.delete(`/teacher/question-packages/${id}`)).data,
};

export const questionApi = (packageId) => {
    const base = `/teacher/question-packages/${packageId}/questions`;

    return {
        list: async () => (await http.get(base)).data.data,
        // formData: multipart (teks + gambar)
        create: async (formData) => (await http.post(base, formData)).data.data,
        update: async (id, formData) => (await http.post(`${base}/${id}`, formData)).data.data,
        destroy: async (id) => (await http.delete(`${base}/${id}`)).data,
        reorder: async (ids) => (await http.put(`${base}/reorder`, { ids })).data,
    };
};
