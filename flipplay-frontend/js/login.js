import { API_BASE_URL } from './config.js';
import { consumeFlashMessage, saveAuthSession } from './api.js';
import {
    clearFieldErrors,
    initNavbar,
    renderAlert,
    setButtonLoading,
    showFieldErrors,
} from './ui.js';

initNavbar('login');

const form = document.getElementById('login-form');
const alertEl = document.getElementById('login-alert');
const submitBtn = document.getElementById('login-submit-btn');
const emailInput = document.getElementById('email');
const passwordInput = document.getElementById('password');

const REASON_MESSAGES = {
    expired: {
        type: 'warning',
        text: 'Sesi Anda telah berakhir atau token tidak valid (401). Silakan login kembali.',
    },
    unauthenticated: {
        type: 'warning',
        text: 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.',
    },
    forbidden: {
        type: 'error',
        text: 'Akses ditolak (403): Halaman Creator Studio hanya dapat diakses oleh role creator.',
    },
    logged_out: {
        type: 'success',
        text: 'Anda telah berhasil logout. Token sesi sudah dihapus.',
    },
    registered: {
        type: 'success',
        text: 'Registrasi berhasil! Silakan login menggunakan akun baru Anda.',
    },
};

function initLoginAlerts() {
    const params = new URLSearchParams(window.location.search);
    const prefilledEmail = params.get('email');
    if (prefilledEmail && emailInput) {
        emailInput.value = prefilledEmail;
    }

    const flash = consumeFlashMessage();
    if (flash?.text) {
        renderAlert(alertEl, flash.type || 'info', flash.text);
        return;
    }

    const reason = params.get('reason');
    if (reason && REASON_MESSAGES[reason]) {
        const msg = REASON_MESSAGES[reason];
        renderAlert(alertEl, msg.type, msg.text);
    }
}

initLoginAlerts();

// Tombol isi cepat akun demo (User & Creator)
document.querySelectorAll('.demo-account-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
        emailInput.value = btn.dataset.demoEmail || '';
        passwordInput.value = btn.dataset.demoPassword || '';
        clearFieldErrors(form);
        renderAlert(alertEl, null, '');
        emailInput.focus();
    });
});

//mencegah reload halaman
form.addEventListener('submit', async (event) => {
    event.preventDefault();
    clearFieldErrors(form);
    renderAlert(alertEl, null, '');

    const payload = {
        email: emailInput.value.trim(),
        password: passwordInput.value,
    };

    setButtonLoading(submitBtn, true, 'Memproses login...');

    try {
        // Login memakai fetch langsung (bukan apiFetch) karena belum ada token JWT
        const response = await fetch(`${API_BASE_URL}/auth/login`, {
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
            renderAlert(alertEl, 'error', result?.message || 'Periksa kembali input email dan password Anda.');
            return;
        }

        if (!response.ok) {
            renderAlert(alertEl, 'error', result?.message || 'Email atau password salah.');
            return;
        }

        if (!result?.token || !result?.user) {
            renderAlert(alertEl, 'error', 'Respons login dari server tidak lengkap.');
            return;
        }

        // Response /api/auth/login mengembalikan token & user langsung pada root JSON
        saveAuthSession(result.token, result.user);
        window.location.href = 'index.html';
    } catch {
        renderAlert(
            alertEl,
            'error',
            'Gagal terhubung ke server API. Pastikan Laravel berjalan (php artisan serve) dan CORS sudah dikonfigurasi.'
        );
    } finally {
        setButtonLoading(submitBtn, false);
    }
});

