import http from './http';

export const getWebsiteSettings = async () => {
    const { data } = await http.get('/superadmin/website-settings');
    return data.data;
};

// formData: multipart (teks + file). Mengembalikan { message, data }.
export const saveWebsiteSettings = async (formData) => {
    const { data } = await http.post('/superadmin/website-settings', formData);
    return data;
};

export const getFaqs = async () => (await http.get('/superadmin/faqs')).data.data;
export const createFaq = async (payload) => (await http.post('/superadmin/faqs', payload)).data.data;
export const updateFaq = async (id, payload) =>
    (await http.put(`/superadmin/faqs/${id}`, payload)).data.data;
export const deleteFaq = async (id) => http.delete(`/superadmin/faqs/${id}`);
export const reorderFaqs = async (ids) => http.put('/superadmin/faqs/reorder', { ids });

export const getProcedures = async () => (await http.get('/superadmin/work-procedures')).data.data;
export const createProcedure = async (payload) =>
    (await http.post('/superadmin/work-procedures', payload)).data.data;
export const updateProcedure = async (id, payload) =>
    (await http.put(`/superadmin/work-procedures/${id}`, payload)).data.data;
export const deleteProcedure = async (id) => http.delete(`/superadmin/work-procedures/${id}`);
export const reorderProcedures = async (ids) =>
    http.put('/superadmin/work-procedures/reorder', { ids });
