import { apiFetch, requireCreatorGuard } from './api.js';
import {
    buildMediaThumbnail,
    clearFieldErrors,
    escapeHtml,
    initNavbar,
    renderAlert,
    setButtonLoading,
    showFieldErrors,
    showToast,
} from './ui.js';

// Route guard: segera alihkan ke halaman login jika belum login atau bukan role creator
if (!requireCreatorGuard()) {
    throw new Error('Route guard redirected unauthorized user.');
}

initNavbar('studio');

const studioAlertEl = document.getElementById('studio-alert');
const formAlertEl = document.getElementById('form-alert');
const studioListEl = document.getElementById('studio-list');
const studioListStatusEl = document.getElementById('studio-list-status');
const studioListCountEl = document.getElementById('studio-list-count');
const refreshStudioBtn = document.getElementById('refresh-studio-btn');
const studioSearchInput = document.getElementById('studio-search');
const studioMineCheckbox = document.getElementById('studio-mine-only');

const statTotalEl = document.getElementById('stat-total');
const statAvailableEl = document.getElementById('stat-available');
const statThumbnailsEl = document.getElementById('stat-thumbnails');

const mediaForm = document.getElementById('media-form');
const editingMediaIdInput = document.getElementById('editing-media-id');
const formHeadingEl = document.getElementById('form-heading');
const cancelEditBtn = document.getElementById('cancel-edit-btn');
const mediaSubmitBtn = document.getElementById('media-submit-btn');

const mediaTypeSelect = document.getElementById('media_type');
const videoFieldsEl = document.getElementById('video-fields');
const readingFieldsEl = document.getElementById('reading-fields');

const thumbnailInput = document.getElementById('thumbnail');
const thumbPreviewBox = document.getElementById('thumb-preview-box');
const thumbPreviewImg = document.getElementById('thumb-preview-img');
const thumbPreviewName = document.getElementById('thumb-preview-name');
const thumbPreviewLink = document.getElementById('thumb-preview-link');

const thumbModalEl = document.getElementById('thumb-modal');
const closeThumbModalBtn = document.getElementById('close-thumb-modal');
const thumbModalAlertEl = document.getElementById('thumb-modal-alert');
const thumbModalMediaNameEl = document.getElementById('thumb-modal-media-name');
const thumbUploadForm = document.getElementById('thumb-upload-form');
const thumbMediaIdInput = document.getElementById('thumb-media-id');
const quickThumbInput = document.getElementById('quick-thumbnail-input');
const thumbUploadSubmitBtn = document.getElementById('thumb-upload-submit-btn');

let studioItems = [];
let previewObjectUrl = null;

function syncMediaTypeFields() {
    const isVideo = mediaTypeSelect.value === 'Streaming Video';
    videoFieldsEl.classList.toggle('hidden', !isVideo);
    readingFieldsEl.classList.toggle('hidden', isVideo);
}

function clearThumbPreview() {
    if (previewObjectUrl) {
        URL.revokeObjectURL(previewObjectUrl);
        previewObjectUrl = null;
    }
    thumbPreviewBox.classList.add('hidden');
    thumbPreviewImg.src = '';
    thumbPreviewName.textContent = '';
    thumbPreviewLink.classList.add('hidden');
    thumbPreviewLink.href = '#';
}

function showExistingThumbPreview(url, label) {
    clearThumbPreview();
    if (!url) return;
    thumbPreviewImg.src = url;
    thumbPreviewImg.classList.remove('hidden');
    thumbPreviewName.textContent = label || 'Cover tersimpan di server';
    thumbPreviewLink.href = url;
    thumbPreviewLink.classList.remove('hidden');
    thumbPreviewBox.classList.remove('hidden');
}

function resetFormToCreateMode() {
    mediaForm.reset();
    editingMediaIdInput.value = '';
    mediaForm.available.checked = true;
    formHeadingEl.textContent = 'Tambah Konten Baru';
    mediaSubmitBtn.dataset.originalText = 'Simpan Konten';
    mediaSubmitBtn.textContent = 'Simpan Konten';
    cancelEditBtn.classList.add('hidden');
    clearFieldErrors(mediaForm);
    renderAlert(formAlertEl, null, '');
    clearThumbPreview();
    syncMediaTypeFields();
}

function enterEditMode(media) {
    clearFieldErrors(mediaForm);
    renderAlert(formAlertEl, null, '');

    editingMediaIdInput.value = String(media.id);
    formHeadingEl.textContent = `Edit Konten #${media.id}`;
    mediaSubmitBtn.dataset.originalText = 'Simpan Perubahan';
    mediaSubmitBtn.textContent = 'Simpan Perubahan';
    cancelEditBtn.classList.remove('hidden');

    mediaForm.title.value = media.title || '';
    mediaForm.media_type.value = media.media_type || 'Streaming Video';
    mediaForm.category.value = media.category || '';
    mediaForm.genre.value = media.genre || '';
    mediaForm.release_year.value = media.release_year ?? '';
    mediaForm.rating.value = media.rating ?? '';
    mediaForm.synopsis.value = media.synopsis || '';
    mediaForm.available.checked = Boolean(media.available);

    mediaForm.total_episodes.value = media.total_episodes ?? '';
    mediaForm.duration_minutes.value = media.duration_minutes ?? '';
    mediaForm.studio.value = media.studio || '';
    mediaForm.author.value = media.author || '';
    mediaForm.total_chapters.value = media.total_chapters ?? '';
    mediaForm.publisher.value = media.publisher || '';
    thumbnailInput.value = '';

    syncMediaTypeFields();

    if (media.thumbnail_url) {
        showExistingThumbPreview(media.thumbnail_url, `Cover saat ini: ${media.thumbnail_path || ''}`);
    } else {
        clearThumbPreview();
    }

    mediaForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function updateStats(items) {
    statTotalEl.textContent = String(items.length);
    statAvailableEl.textContent = String(items.filter((m) => m.available).length);
    statThumbnailsEl.textContent = String(items.filter((m) => Boolean(m.thumbnail_url)).length);
}

function renderStudioList(items) {
    studioListCountEl.textContent = `${items.length} konten`;
    updateStats(items);

    if (items.length === 0) {
        studioListEl.innerHTML = `
            <div class="empty-state">
                <h3>Belum ada konten ditemukan</h3>
                <p>Tambahkan konten baru melalui form di samping untuk mulai mengisi katalog FlipPlay.</p>
            </div>
        `;
        return;
    }

    studioListEl.innerHTML = items
        .map((media) => {
            const availabilityBadge = media.available
                ? '<span class="tag" style="background: var(--success-soft); color: #6ee7b7;">Tersedia</span>'
                : '<span class="tag">Belum Tersedia</span>';

            const thumbUrlRow = media.thumbnail_url
                ? `<a href="${escapeHtml(media.thumbnail_url)}" target="_blank" rel="noopener noreferrer" class="thumb-url-link">Lihat URL File Cover ↗</a>`
                : '<span class="form-hint">Belum ada cover diunggah</span>';

            return `
                <article class="studio-item">
                    <div class="studio-item-thumb">
                        ${buildMediaThumbnail(media)}
                    </div>
                    <div class="studio-item-content">
                        <div class="studio-item-header">
                            <div>
                                <h3 class="studio-item-title">${escapeHtml(media.title)}</h3>
                                <div class="media-meta-row" style="margin-top: 0.25rem;">
                                    <span class="tag tag-primary">${escapeHtml(media.media_type)}</span>
                                    <span class="tag">${escapeHtml(media.category)}</span>
                                    <span class="tag">${escapeHtml(media.release_year)}</span>
                                    <span class="tag">★ ${escapeHtml(Number(media.rating).toFixed(1))}</span>
                                    ${availabilityBadge}
                                </div>
                            </div>
                        </div>

                        <p class="media-genre" style="margin: 0.15rem 0;">${escapeHtml(media.genre)}</p>
                        <div>${thumbUrlRow}</div>

                        <div class="studio-item-actions">
                            <button type="button" class="btn btn-secondary btn-sm" data-studio-action="edit" data-id="${media.id}">Edit</button>
                            <button type="button" class="btn btn-outline btn-sm" data-studio-action="upload-thumb" data-id="${media.id}">Ganti Cover</button>
                            <button type="button" class="btn btn-danger btn-sm" data-studio-action="delete" data-id="${media.id}">Hapus</button>
                        </div>
                    </div>
                </article>
            `;
        })
        .join('');
}

async function loadStudioMedia() {
    renderAlert(studioAlertEl, null, '');
    studioListStatusEl.textContent = 'Memuat daftar konten Creator Studio...';
    studioListEl.innerHTML = `
        <div class="loading-box">
            <span class="spinner spinner-lg"></span>
            <span>Mengambil data dari GET /api/creator-studio/media...</span>
        </div>
    `;

    const params = new URLSearchParams();
    if (studioSearchInput.value.trim()) {
        params.set('title', studioSearchInput.value.trim());
    }
    if (studioMineCheckbox.checked) {
        params.set('mine', '1');
    }

    const queryString = params.toString() ? `?${params.toString()}` : '';

    try {
        const result = await apiFetch(`/creator-studio/media${queryString}`);
        studioItems = Array.isArray(result?.data) ? result.data : [];
        studioListStatusEl.textContent = result?.message || 'Daftar konten Creator Studio berhasil dimuat.';
        renderStudioList(studioItems);
    } catch (error) {
        if (error.status === 401) return; // Sudah ditangani oleh handleExpiredSession()

        studioListStatusEl.textContent = 'Gagal memuat data Creator Studio.';

        if (error.status === 403) {
            renderAlert(
                studioAlertEl,
                'error',
                `Akses ditolak (403 Forbidden): ${error.message || 'Hanya akun dengan role creator yang dapat mengakses Creator Studio.'}`
            );
        } else {
            renderAlert(studioAlertEl, 'error', error.message || 'Gagal memuat daftar konten.');
        }

        studioListEl.innerHTML = `
            <div class="empty-state">
                <h3>Tidak dapat memuat konten</h3>
                <p>${escapeHtml(error.message || 'Terjadi kesalahan saat menghubungi backend.')}</p>
            </div>
        `;
    }
}

function buildMediaFormData(isEdit) {
    const formData = new FormData();

    formData.append('title', mediaForm.title.value.trim());
    formData.append('media_type', mediaForm.media_type.value);
    formData.append('category', mediaForm.category.value.trim());
    formData.append('genre', mediaForm.genre.value.trim());
    formData.append('release_year', mediaForm.release_year.value.trim());
    formData.append('rating', mediaForm.rating.value.trim());
    formData.append('synopsis', mediaForm.synopsis.value.trim());
    formData.append('available', mediaForm.available.checked ? 'true' : 'false');

    if (mediaForm.media_type.value === 'Streaming Video') {
        if (mediaForm.total_episodes.value.trim() !== '') {
            formData.append('total_episodes', mediaForm.total_episodes.value.trim());
        }
        if (mediaForm.duration_minutes.value.trim() !== '') {
            formData.append('duration_minutes', mediaForm.duration_minutes.value.trim());
        }
        if (mediaForm.studio.value.trim() !== '') {
            formData.append('studio', mediaForm.studio.value.trim());
        }
    } else {
        if (mediaForm.author.value.trim() !== '') {
            formData.append('author', mediaForm.author.value.trim());
        }
        if (mediaForm.total_chapters.value.trim() !== '') {
            formData.append('total_chapters', mediaForm.total_chapters.value.trim());
        }
        if (mediaForm.publisher.value.trim() !== '') {
            formData.append('publisher', mediaForm.publisher.value.trim());
        }
    }

    if (thumbnailInput.files && thumbnailInput.files.length > 0) {
        formData.append('thumbnail', thumbnailInput.files[0]);
    }

    // Method spoofing Laravel agar multipart/form-data (upload file) tetap berfungsi saat PATCH
    if (isEdit) {
        formData.append('_method', 'PATCH');
    }

    return formData;
}

mediaForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    clearFieldErrors(mediaForm);
    renderAlert(formAlertEl, null, '');

    const editingId = editingMediaIdInput.value.trim();
    const isEdit = editingId !== '';
    const formData = buildMediaFormData(isEdit);

    setButtonLoading(
        mediaSubmitBtn,
        true,
        isEdit ? 'Memperbarui konten...' : 'Menyimpan konten...'
    );

    try {
        const endpoint = isEdit ? `/creator-studio/media/${editingId}` : '/creator-studio/media';
        const result = await apiFetch(endpoint, {
            method: 'POST',
            body: formData,
        });

        const successMsg =
            result?.message ||
            (isEdit ? 'Konten berhasil diperbarui.' : 'Konten baru berhasil ditambahkan.');

        resetFormToCreateMode();
        renderAlert(studioAlertEl, 'success', successMsg);
        showToast(successMsg, 'success');
        await loadStudioMedia();
    } catch (error) {
        if (error.status === 401) return; // Sudah redirect via handleExpiredSession()

        if (error.status === 422) {
            showFieldErrors(mediaForm, error.body?.errors);
            renderAlert(
                formAlertEl,
                'error',
                error.message || 'Validasi gagal (422). Periksa pesan error di masing-masing kolom.'
            );
        } else if (error.status === 403) {
            renderAlert(
                formAlertEl,
                'error',
                `Akses ditolak (403): ${error.message || 'Hanya role creator yang dapat menyimpan konten.'}`
            );
        } else {
            renderAlert(formAlertEl, 'error', error.message || 'Gagal menyimpan konten.');
        }
    } finally {
        setButtonLoading(mediaSubmitBtn, false);
    }
});

async function handleDeleteMedia(media, button) {
    const confirmed = confirm(
        `Yakin ingin menghapus konten "${media.title}"? Tindakan ini tidak dapat dibatalkan.`
    );
    if (!confirmed) return;

    setButtonLoading(button, true, 'Menghapus...');

    try {
        const result = await apiFetch(`/creator-studio/media/${media.id}`, {
            method: 'DELETE',
        });

        if (editingMediaIdInput.value === String(media.id)) {
            resetFormToCreateMode();
        }

        const msg = result?.message || `Konten "${media.title}" berhasil dihapus.`;
        renderAlert(studioAlertEl, 'success', msg);
        showToast(msg, 'success');
        await loadStudioMedia();
    } catch (error) {
        if (error.status === 401) return; // Sudah redirect via handleExpiredSession()

        if (error.status === 403) {
            renderAlert(
                studioAlertEl,
                'error',
                'Akses ditolak (403): Anda tidak memiliki hak untuk menghapus konten ini.'
            );
        } else if (error.status === 404) {
            showToast('Konten tidak ditemukan atau sudah terhapus sebelumnya.', 'warning');
            await loadStudioMedia();
        } else {
            renderAlert(studioAlertEl, 'error', error.message || 'Gagal menghapus konten.');
        }
    } finally {
        setButtonLoading(button, false);
    }
}

function openQuickThumbModal(media) {
    thumbMediaIdInput.value = String(media.id);
    thumbModalMediaNameEl.textContent = `Konten: ${media.title}`;
    quickThumbInput.value = '';
    clearFieldErrors(thumbUploadForm);
    renderAlert(thumbModalAlertEl, null, '');
    thumbModalEl.classList.remove('hidden');
}

thumbUploadForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    clearFieldErrors(thumbUploadForm);
    renderAlert(thumbModalAlertEl, null, '');

    const mediaId = thumbMediaIdInput.value;
    const formData = new FormData();
    if (quickThumbInput.files && quickThumbInput.files.length > 0) {
        formData.append('thumbnail', quickThumbInput.files[0]);
    }

    setButtonLoading(thumbUploadSubmitBtn, true, 'Mengunggah...');

    try {
        const result = await apiFetch(`/creator-studio/media/${mediaId}/thumbnail`, {
            method: 'POST',
            body: formData,
        });

        thumbModalEl.classList.add('hidden');
        const msg = result?.message || 'Thumbnail konten berhasil diperbarui.';
        renderAlert(studioAlertEl, 'success', msg);
        showToast(msg, 'success');
        await loadStudioMedia();
    } catch (error) {
        if (error.status === 401) return;

        if (error.status === 422) {
            showFieldErrors(thumbUploadForm, error.body?.errors);
            renderAlert(thumbModalAlertEl, 'error', error.message || 'File thumbnail tidak valid.');
        } else if (error.status === 403) {
            renderAlert(thumbModalAlertEl, 'error', 'Akses ditolak (403): Hanya role creator yang diizinkan.');
        } else {
            renderAlert(thumbModalAlertEl, 'error', error.message || 'Gagal mengunggah thumbnail.');
        }
    } finally {
        setButtonLoading(thumbUploadSubmitBtn, false);
    }
});

// Event Listeners
mediaTypeSelect.addEventListener('change', syncMediaTypeFields);
cancelEditBtn.addEventListener('click', resetFormToCreateMode);

thumbnailInput.addEventListener('change', () => {
    const file = thumbnailInput.files?.[0];
    if (!file) {
        clearThumbPreview();
        return;
    }

    clearThumbPreview();
    const sizeKb = (file.size / 1024).toFixed(1);
    thumbPreviewName.textContent = `${file.name} (${sizeKb} KB)`;

    if (file.type.startsWith('image/')) {
        previewObjectUrl = URL.createObjectURL(file);
        thumbPreviewImg.src = previewObjectUrl;
        thumbPreviewImg.classList.remove('hidden');
    } else {
        thumbPreviewImg.classList.add('hidden');
    }

    thumbPreviewBox.classList.remove('hidden');
});

studioListEl.addEventListener('click', (event) => {
    const button = event.target.closest('button[data-studio-action]');
    if (!button) return;

    const action = button.dataset.studioAction;
    const mediaId = Number(button.dataset.id);
    const media = studioItems.find((item) => item.id === mediaId);
    if (!media) return;

    if (action === 'edit') {
        enterEditMode(media);
    } else if (action === 'upload-thumb') {
        openQuickThumbModal(media);
    } else if (action === 'delete') {
        handleDeleteMedia(media, button);
    }
});

refreshStudioBtn.addEventListener('click', async () => {
    setButtonLoading(refreshStudioBtn, true, 'Memuat...');
    try {
        await loadStudioMedia();
    } finally {
        setButtonLoading(refreshStudioBtn, false);
    }
});

let searchTimer = null;
studioSearchInput.addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => loadStudioMedia(), 300);
});

studioMineCheckbox.addEventListener('change', () => loadStudioMedia());

closeThumbModalBtn.addEventListener('click', () => {
    thumbModalEl.classList.add('hidden');
});

thumbModalEl.addEventListener('click', (event) => {
    if (event.target === thumbModalEl) {
        thumbModalEl.classList.add('hidden');
    }
});

// Inisialisasi halaman Creator Studio
syncMediaTypeFields();
loadStudioMedia();
