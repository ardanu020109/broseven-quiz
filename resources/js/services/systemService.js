import http from './http';

export const ping = async () => {
    const { data } = await http.get('/ping');
    return data;
};
