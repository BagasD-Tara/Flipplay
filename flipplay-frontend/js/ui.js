import { getStoredRole, getStoredToken, getStoredUser, logout } from './api.js';

/**
 * Sanitasi string sebelum dimasukkan ke template HTML untuk mencegah celah XSS.
 */
export function escapeHtml(value) {
    if (value === null || value === undefined) return '';
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

/**
 * Menghapus seluruh pesan error validasi per field di dalam form.
 */
export function clearFieldErrors(form) {
    if (!form) return;
    form.querySelectorAll('[id^="error-"]').forEach((el) => {
        el.textContent = '';
        el.classList.add('hidden');
    });
    form.querySelectorAll('.input-invalid').forEach((el) => {
        el.classList.remove('input-invalid');
        el.removeAttribute('aria-invalid');
    });
}

/**
 * Menampilkan pesan error validasi 422 Laravel pada masing-masing field form.
 */
export function showFieldErrors(form, errors = {}) {
    if (!form || !errors || typeof errors !== 'object') return;
    Object.entries(errors).forEach(([field, messages]) => {
        const message = Array.isArray(messages) ? messages[0] : String(messages);
        const errorEl = form.querySelector(`#error-${field}`);
        if (errorEl) {
            errorEl.textContent = message;
            errorEl.classList.remove('hidden');
        }
        const inputEl = form.querySelector(`[name="${field}"]`);
        if (inputEl) {
            inputEl.classList.add('input-invalid');
            inputEl.setAttribute('aria-invalid', 'true');
        }
    });
}

/**
 * Menampilkan notifikasi banner di elemen alert tertentu.
 */
export function renderAlert(container, type, message) {
    if (!container) return;
    if (!message) {
        container.innerHTML = '';
        container.className = 'alert hidden';
        return;
    }
    const labels = {
        success: 'Berhasil',
        error: 'Gagal',
        warning: 'Perhatian',
        info: 'Info',
    };
    container.className = `alert alert-${type}`;
    container.innerHTML = `
        <span class="alert-badge">${escapeHtml(labels[type] || 'Info')}</span>
        <span class="alert-text">${escapeHtml(message)}</span>
    `;
}

/**
 * Menampilkan toast melayang sementara untuk umpan balik aksi pengguna.
 */
export function showToast(message, type = 'info') {
    let stack = document.getElementById('toast-stack');
    if (!stack) {
        stack = document.createElement('div');
        stack.id = 'toast-stack';
        stack.className = 'toast-stack';
        document.body.appendChild(stack);
    }

    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.setAttribute('role', 'status');
    toast.textContent = message;
    stack.appendChild(toast);

    requestAnimationFrame(() => toast.classList.add('toast-visible'));

    setTimeout(() => {
        toast.classList.remove('toast-visible');
        setTimeout(() => toast.remove(), 250);
    }, 3600);
}

/**
 * Mengatur tombol menjadi loading state selama request berjalan untuk mencegah double-submit.
 */
export function setButtonLoading(button, isLoading, loadingText = 'Memproses...') {
    if (!button) return;
    if (isLoading) {
        if (!button.dataset.originalText) {
            button.dataset.originalText = button.textContent.trim();
        }
        button.disabled = true;
        button.classList.add('is-loading');
        button.innerHTML = `<span class="spinner" aria-hidden="true"></span><span>${escapeHtml(loadingText)}</span>`;
    } else {
        button.disabled = false;
        button.classList.remove('is-loading');
        button.textContent = button.dataset.originalText || 'Simpan';
    }
}

/**
 * Menyesuaikan tampilan navbar berdasarkan status login dan role pengguna.
 * Menu Creator Studio HANYA ditampilkan untuk role `creator`.
 */
export function initNavbar(activePage = 'home') {
    const token = getStoredToken();
    const role = getStoredRole();
    const user = getStoredUser();

    const creatorMenuEl = document.getElementById('creator-studio-menu');
    const collectionMenuEl = document.getElementById('collection-menu');
    const guestActionsEl = document.getElementById('nav-guest-actions');
    const userActionsEl = document.getElementById('nav-user-actions');
    const userNameEl = document.getElementById('nav-user-name');
    const userRoleEl = document.getElementById('nav-user-role');
    const logoutBtn = document.getElementById('logout-btn');

    // Sesuaikan visibilitas menu Creator Studio berdasarkan role
    if (creatorMenuEl) {
        if (token && role === 'creator') {
            creatorMenuEl.classList.remove('hidden');
        } else {
            creatorMenuEl.classList.add('hidden');
        }
    }

    if (collectionMenuEl) {
        if (token) {
            collectionMenuEl.classList.remove('hidden');
        } else {
            collectionMenuEl.classList.add('hidden');
        }
    }

    if (guestActionsEl && userActionsEl) {
        if (token && user) {
            guestActionsEl.classList.add('hidden');
            userActionsEl.classList.remove('hidden');
            if (userNameEl) {
                userNameEl.textContent = user.name || user.email || 'Pengguna';
            }
            if (userRoleEl) {
                const normalizedRole = role || user.role || 'user';
                userRoleEl.textContent = normalizedRole.toUpperCase();
                userRoleEl.className = `role-pill role-${normalizedRole}`;
            }
        } else {
            guestActionsEl.classList.remove('hidden');
            userActionsEl.classList.add('hidden');
        }
    }

    document.querySelectorAll('[data-nav-page]').forEach((link) => {
        if (link.dataset.navPage === activePage) {
            link.classList.add('active');
        } else {
            link.classList.remove('active');
        }
    });

    if (logoutBtn && !logoutBtn.dataset.bound) {
        logoutBtn.dataset.bound = 'true';
        logoutBtn.addEventListener('click', async () => {
            setButtonLoading(logoutBtn, true, 'Keluar...');
            await logout();
        });
    }
}

/**
 * Fallback visual SVG jika media belum memiliki file thumbnail yang diunggah.
 */
export function buildMediaThumbnail(media) {
    if (media.thumbnail_url) {
        return `
            <img
                src="${escapeHtml(media.thumbnail_url)}"
                alt="Cover ${escapeHtml(media.title)}"
                class="media-thumb-img"
                loading="lazy"
            >
        `;
    }

    const isVideo = media.media_type === 'Streaming Video';
    const iconLabel = isVideo ? 'VIDEO' : 'READING';
    const category = escapeHtml(media.category || 'Media');
    const initials = escapeHtml((media.title || 'FP').slice(0, 2).toUpperCase());

    return `
        <div class="media-thumb-placeholder ${isVideo ? 'thumb-video' : 'thumb-reading'}">
            <span class="thumb-badge">${iconLabel}</span>
            <span class="thumb-initials">${initials}</span>
            <span class="thumb-category">${category}</span>
        </div>
    `;
}

