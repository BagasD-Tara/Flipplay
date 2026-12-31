import { API_BASE_URL } from './config.js';

const STORAGE_KEYS = {
    TOKEN: 'token',
    ROLE: 'userRole',
    USER: 'user',
    FLASH: 'flipplay_flash',
};

export function getStoredToken() {
    return localStorage.getItem(STORAGE_KEYS.TOKEN);
}

export function getStoredRole() {
    return localStorage.getItem(STORAGE_KEYS.ROLE);
}

export function getStoredUser() {
    const raw = localStorage.getItem(STORAGE_KEYS.USER);
    if (!raw) return null;
    try {
        return JSON.parse(raw);
    } catch {
        return null;
    }
}

export function saveAuthSession(token, user) {
    if (token) {
        localStorage.setItem(STORAGE_KEYS.TOKEN, token);
    }
    if (user) {
        localStorage.setItem(STORAGE_KEYS.ROLE, user.role || 'user');
        localStorage.setItem(STORAGE_KEYS.USER, JSON.stringify(user));
    }
}

export function clearAuthSession() {
    localStorage.removeItem(STORAGE_KEYS.TOKEN);
    localStorage.removeItem(STORAGE_KEYS.ROLE);
    localStorage.removeItem(STORAGE_KEYS.USER);
}

export function setFlashMessage(type, text) {
    sessionStorage.setItem(STORAGE_KEYS.FLASH, JSON.stringify({ type, text }));
}

export function consumeFlashMessage() {
    const raw = sessionStorage.getItem(STORAGE_KEYS.FLASH);
    if (!raw) return null;
    sessionStorage.removeItem(STORAGE_KEYS.FLASH);
    try {
        return JSON.parse(raw);
    } catch {
        return null;
    }
}

/**
 * Penanganan global ketika token JWT kedaluwarsa, dihapus, atau tidak valid (401).
 */
export function handleExpiredSession(customMessage) {
    clearAuthSession();
    setFlashMessage(
        'warning',
        customMessage || 'Sesi Anda telah berakhir atau token tidak valid (401). Silakan login kembali.'
    );
    window.location.href = 'login.html?reason=expired';
}

/**
 * Route guard untuk halaman Creator Studio.
 * Mengalihkan pengguna ke halaman login apabila belum login atau bukan role creator.
 */
export function requireCreatorGuard() {
    const token = getStoredToken();
    const role = getStoredRole();

    if (!token) {
        setFlashMessage(
            'warning',
            'Silakan login terlebih dahulu untuk mengakses halaman Creator Studio.'
        );
        window.location.replace('login.html?reason=unauthenticated');
        return false;
    }

    if (role !== 'creator') {
        setFlashMessage(
            'error',
            'Akses ditolak: Halaman Creator Studio hanya dapat diakses oleh akun dengan role creator.'
        );
        window.location.replace('login.html?reason=forbidden');
        return false;
    }

    return true;
}

/**
 * Fungsi pembungkus fetch terpusat untuk seluruh request ke Laravel REST API.
 */
export async function apiFetch(endpoint, options = {}) {
    const { skipAuthRedirect = false, ...fetchOptions } = options;
    const token = getStoredToken();

    const headers = {
        Accept: 'application/json',
        ...(fetchOptions.headers || {}),
    };

    if (!(fetchOptions.body instanceof FormData) && fetchOptions.body !== undefined) {
        if (!headers['Content-Type']) {
            headers['Content-Type'] = 'application/json';
        }
    }

    if (token) {
        headers['Authorization'] = `Bearer ${token}`;
    }

    let response;
    try {
        response = await fetch(`${API_BASE_URL}${endpoint}`, {
            ...fetchOptions,
            headers,
        });
    } catch {
        const networkError = new Error(
            'Gagal terhubung ke server API. Pastikan backend Laravel aktif dan konfigurasi CORS sudah sesuai.'
        );
        networkError.status = 0;
        throw networkError;
    }

    if (response.status === 401) {
        const errorBody = await response.json().catch(() => null);
        if (!skipAuthRedirect) {
            handleExpiredSession(
                'Sesi Anda telah berakhir atau token tidak valid. Silakan login kembali.'
            );
        }
        const authError = new Error(errorBody?.message || 'Sesi berakhir, silakan login ulang.');
        authError.status = 401;
        authError.body = errorBody;
        throw authError;
    }

    if (!response.ok) {
        const errorBody = await response.json().catch(() => null);
        const error = new Error(
            errorBody?.message || `Terjadi kesalahan pada server (HTTP ${response.status}).`
        );
        error.status = response.status;
        error.body = errorBody;
        throw error;
    }

    if (response.status === 204) {
        return null;
    }

    return response.json();
}

/**
 * Memanggil endpoint logout untuk mem-blacklist token di server,
 * lalu selalu menghapus token & sesi lokal di blok finally.
 */
export async function logout() {
    try {
        if (getStoredToken()) {
            await apiFetch('/auth/logout', {
                method: 'POST',
                skipAuthRedirect: true,
            });
        }
    } catch {
        // Tetap lanjut menghapus sesi lokal meskipun token sudah kedaluwarsa di server
    } finally {
        clearAuthSession();
        setFlashMessage('success', 'Anda telah berhasil logout. Token sesi sudah dihapus.');
        window.location.href = 'login.html?reason=logged_out';
    }
}

