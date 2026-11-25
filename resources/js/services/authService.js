import http from './http';

export const login = async (credentials) => {
    const { data } = await http.post('/auth/login', credentials, { skipAuthRedirect: true });
    return data.data;
};

export const me = async () => {
    const { data } = await http.get('/auth/me', { skipAuthRedirect: true });
    return data.data;
};

export const logout = async () => {
    await http.post('/auth/logout', null, { skipAuthRedirect: true });
};
