import http from './http';

export const getLanding = async () => {
    const { data } = await http.get('/public/landing', { skipAuthRedirect: true });
    return data.data;
};
