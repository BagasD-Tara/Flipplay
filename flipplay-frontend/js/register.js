import { API_BASE_URL } from './config.js';
import { setFlashMessage } from './api.js';
import {
    clearFieldErrors,
    initNavbar,
    renderAlert,
    setButtonLoading,
    showFieldErrors,
} from './ui.js';

initNavbar('register');

const form = document.getElementById('register-form');
const alertEl = document.getElementById('register-alert');
const submitBtn = document.getElementById('register-submit-btn');

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    clearFieldErrors(form);
    renderAlert(alertEl, null, '');

    const payload = {
        name: form.name.value.trim(),
        email: form.email.value.trim(),
        password: form.password.value,
        subscription_plan: form.subscription_plan.value,
    };

    const rawUsername = form.username.value.trim();
    if (rawUsername !== '') {
        payload.username = rawUsername;
    }

    setButtonLoading(submitBtn, true, 'Mendaftarkan akun...');

    try {
        const response = await fetch(`${API_BASE_URL}/auth/register`, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(payload),
        });

        const result = await response.json().catch(() => null);

        if (response.status === 422) {
            showFieldErrors(form, result?.errors);
            renderAlert(
                alertEl,
                'error',
                result?.message || 'Data registrasi belum valid. Periksa pesan error di setiap kolom.'
            );
            return;
        }

        if (!response.ok) {
            renderAlert(alertEl, 'error', result?.message || 'Gagal mendaftarkan akun.');
            return;
        }

        setFlashMessage(
            'success',
            `Akun ${result?.user?.name || payload.name} berhasil didaftarkan dengan role '${result?.user?.role || 'user'}'. Silakan login.`
        );
        const query = new URLSearchParams({
            reason: 'registered',
            email: payload.email,
        });
        window.location.href = `login.html?${query.toString()}`;
    } catch {
        renderAlert(
            alertEl,
            'error',
            'Gagal terhubung ke server API. Pastikan server Laravel berjalan dan konfigurasi CORS sudah benar.'
        );
    } finally {
        setButtonLoading(submitBtn, false);
    }
});

