import http from './http';

export const updateProfile = async (payload) => (await http.put('/account/profile', payload)).data.data;

export const updatePassword = async (payload) => (await http.put('/account/password', payload)).data;

export const uploadPhoto = async (file) => {
    const form = new FormData();
    form.append('photo', file);

    return (await http.post('/account/photo', form)).data.data;
};

export const deletePhoto = async () => (await http.delete('/account/photo')).data.data;

export const getNotifications = async () => (await http.get('/notifications')).data.data;
