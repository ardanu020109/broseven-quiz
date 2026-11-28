import axios from 'axios';

const http = axios.create({
    baseURL: '/api',
    headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
});

let refreshing = null;

// GET apa pun melalui middleware web akan memperbarui cookie XSRF-TOKEN.
function refreshCsrf() {
    refreshing ??= axios
        .get('/api/auth/me', { headers: { Accept: 'application/json' } })
        .catch(() => {})
        .finally(() => {
            refreshing = null;
        });

    return refreshing;
}

http.interceptors.response.use(
    (response) => response,
    async (error) => {
        const config = error.config;
        const status = error.response?.status;

        // Token CSRF kedaluwarsa (419): perbarui lalu ulangi permintaan satu kali.
        if (status === 419 && config && !config._csrfRetried) {
            config._csrfRetried = true;
            await refreshCsrf();

            return http(config);
        }

        // Sesi berakhir / akun dinonaktifkan. Request dengan skipAuthRedirect (login, cek sesi) dikecualikan.
        if (status === 401 && !config?.skipAuthRedirect) {
            window.dispatchEvent(new CustomEvent('auth:expired'));
        }

        return Promise.reject(error);
    }
);

export default http;
