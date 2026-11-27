import http from './http';

export const resultApi = {
    packages: async (params) => (await http.get('/teacher/results/packages', { params })).data,
    package: async (id) => (await http.get(`/teacher/results/packages/${id}`)).data.data,
    rows: async (id, params) => (await http.get(`/teacher/results/packages/${id}/rows`, { params })).data,
    exportFile: (id, params) =>
        http.get(`/teacher/results/packages/${id}/export`, { params, responseType: 'blob' }),

    attempt: async (id) => (await http.get(`/teacher/results/attempts/${id}`)).data.data,
    review: async (attemptId, questionId, isCorrect) =>
        (await http.put(`/teacher/results/attempts/${attemptId}/answers/${questionId}/review`, { is_correct: isCorrect })).data,
    resetReview: async (attemptId, questionId) =>
        (await http.delete(`/teacher/results/attempts/${attemptId}/answers/${questionId}/review`)).data,
};
