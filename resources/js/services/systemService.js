import http from './http';

export const ping = async () => {
    const { data } = await http.get('/ping');
    return data;
};

export const rolePing = async (role) => {
    const { data } = await http.get(`/${role}/ping`);
    return data;
};
