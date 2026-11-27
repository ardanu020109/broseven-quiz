import http from './http';

export const studentApi = {
    dashboard: async () => (await http.get('/student/dashboard')).data.data,
    assignments: async (params) => (await http.get('/student/assignments', { params })).data,
    start: async (id) => (await http.post(`/student/assignments/${id}/start`)).data,

    // Respons berisi { data, meta, links, summary }
    results: async (params) => (await http.get('/student/results', { params })).data,
    result: async (id) => (await http.get(`/student/results/${id}`)).data.data,
};

export const examApi = {
    show: async (id) => (await http.get(`/student/exams/${id}`)).data.data,
    saveAnswers: async (id, answers) => (await http.put(`/student/exams/${id}/answers`, { answers })).data.data,
    submit: async (id, answers) => (await http.post(`/student/exams/${id}/submit`, { answers })).data,
};
