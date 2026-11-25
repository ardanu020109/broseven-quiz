import axios from 'axios';

const http = axios.create({
    baseURL: '/api',
    headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
});

// Jika sesi berakhir / akun dinonaktifkan, beri tahu aplikasi lewat event.
// Request dengan skipAuthRedirect (login, cek sesi) tidak memicu event ini.
http.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error.response?.status === 401 && !error.config?.skipAuthRedirect) {
            window.dispatchEvent(new CustomEvent('auth:expired'));
        }

        return Promise.reject(error);
    }
);

export default http;
