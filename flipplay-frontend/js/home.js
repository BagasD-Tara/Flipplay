import { apiFetch, getStoredToken, getStoredUser } from './api.js';
import {
    buildMediaThumbnail,
    escapeHtml,
    initNavbar,
    renderAlert,
    setButtonLoading,
    showToast,
} from './ui.js';

initNavbar('home');

const homeAlertEl = document.getElementById('home-alert');
const mediaGridEl = document.getElementById('media-grid');
const catalogStatusEl = document.getElementById('catalog-status');
const catalogCountEl = document.getElementById('catalog-count');

const filterForm = document.getElementById('filter-form');
const searchInput = document.getElementById('search-title');
const categorySelect = document.getElementById('filter-category');
const availableSelect = document.getElementById('filter-available');
const filterSubmitBtn = document.getElementById('filter-submit-btn');
const filterResetBtn = document.getElementById('filter-reset-btn');
const refreshCatalogBtn = document.getElementById('refresh-catalog-btn');
const checkSessionBtn = document.getElementById('check-session-btn');

const collectionSectionEl = document.getElementById('collection-section');
const collectionAlertEl = document.getElementById('collection-alert');
const collectionStatusEl = document.getElementById('collection-status');
const collectionGridEl = document.getElementById('collection-grid');
const refreshCollectionBtn = document.getElementById('refresh-collection-btn');

const detailModalEl = document.getElementById('detail-modal');
const detailModalTitleEl = document.getElementById('detail-modal-title');
const detailModalBodyEl = document.getElementById('detail-modal-body');
const closeDetailModalBtn = document.getElementById('close-detail-modal');

let catalogItems = [];
let collectionIds = new Set();

function renderSkeletons(container, count = 6) {
    container.innerHTML = Array.from({ length: count })
        .map(() => '<div class="skeleton-card" aria-hidden="true"></div>')
        .join('');
}

function getExtraMetadata(media) {
    if (media.media_type === 'Streaming Video') {
        const parts = [];
        if (media.studio) parts.push(`Studio: ${media.studio}`);
        if (media.total_episodes) parts.push(`${media.total_episodes} eps`);
        if (media.duration_minutes) parts.push(`${media.duration_minutes} mnt/eps`);
        return parts.join(' • ') || 'Streaming Video';
    }

    const parts = [];
    if (media.author) parts.push(`Penulis: ${media.author}`);
    if (media.total_chapters) parts.push(`${media.total_chapters} ch`);
    if (media.publisher) parts.push(media.publisher);
    return parts.join(' • ') || 'Digital Reading';
}

function renderCatalog(items) {
    catalogCountEl.textContent = `${items.length} konten ditemukan`;

    if (items.length === 0) {
        mediaGridEl.innerHTML = `
            <div class="empty-state" style="grid-column: 1 / -1;">
                <h3>Konten tidak ditemukan</h3>
                <p>Coba ubah kata kunci pencarian atau reset filter untuk melihat seluruh katalog FlipPlay.</p>
            </div>
        `;
        return;
    }

    mediaGridEl.innerHTML = items
        .map((media) => {
            const isInCollection = collectionIds.has(media.id);
            const availabilityClass = media.available ? 'status-available' : 'status-unavailable';
            const availabilityLabel = media.available ? 'Tersedia' : 'Segera Hadir';
            const thumbLink = media.thumbnail_url
                ? `<a href="${escapeHtml(media.thumbnail_url)}" target="_blank" rel="noopener noreferrer" class="thumb-url-link">Buka URL Cover ↗</a>`
                : '';

            const collectionBtnLabel = isInCollection ? '✓ Di Koleksi' : '+ Koleksi';
            const collectionBtnClass = isInCollection ? 'btn-success' : 'btn-primary';

            return `
                <article class="media-card">
                    <div class="media-thumb-wrap">
                        ${buildMediaThumbnail(media)}
                        <span class="thumb-status-badge ${availabilityClass}">${availabilityLabel}</span>
                        <span class="thumb-rating-badge">★ ${escapeHtml(Number(media.rating).toFixed(1))}</span>
                    </div>

                    <div class="media-body">
                        <div class="media-meta-row">
                            <span class="tag tag-primary">${escapeHtml(media.media_type)}</span>
                            <span class="tag">${escapeHtml(media.category)}</span>
                            <span class="tag">${escapeHtml(media.release_year)}</span>
                        </div>

                        <h3 class="media-title">${escapeHtml(media.title)}</h3>
                        <p class="media-genre">${escapeHtml(media.genre)}</p>
                        <p class="media-synopsis">${escapeHtml(media.synopsis)}</p>

                        <div class="media-extra">
                            <div>${escapeHtml(getExtraMetadata(media))}</div>
                            ${thumbLink ? `<div style="margin-top: 0.35rem;">${thumbLink}</div>` : ''}
                        </div>

                        <div class="media-actions">
                            <button type="button" class="btn btn-secondary btn-sm" data-action="detail" data-id="${media.id}">Detail</button>
                            <button
                                type="button"
                                class="btn ${collectionBtnClass} btn-sm"
                                data-action="${isInCollection ? 'remove-collection' : 'add-collection'}"
                                data-id="${media.id}"
                                ${!media.available && !isInCollection ? 'title="Media belum tersedia untuk ditambahkan ke koleksi"' : ''}
                            >
                                ${collectionBtnLabel}
                            </button>
                        </div>
                    </div>
                </article>
            `;
        })
        .join('');
}

async function loadCatalog() {
    renderAlert(homeAlertEl, null, '');
    catalogStatusEl.textContent = 'Memuat katalog FlipPlay...';
    catalogCountEl.textContent = '';
    renderSkeletons(mediaGridEl, 6);

    const params = new URLSearchParams();
    if (searchInput.value.trim()) params.set('title', searchInput.value.trim());
    if (categorySelect.value) params.set('category', categorySelect.value);
    if (availableSelect.value !== '') params.set('available', availableSelect.value);

    const queryString = params.toString() ? `?${params.toString()}` : '';

    try {
        const result = await apiFetch(`/media${queryString}`, { skipAuthRedirect: true });
        catalogItems = Array.isArray(result?.data) ? result.data : [];
        catalogStatusEl.textContent = result?.message || 'Katalog FlipPlay berhasil dimuat.';
        renderCatalog(catalogItems);
    } catch (error) {
        catalogStatusEl.textContent = 'Gagal memuat katalog.';
        renderAlert(homeAlertEl, 'error', error.message || 'Gagal mengambil data katalog dari server.');
        mediaGridEl.innerHTML = `
            <div class="empty-state" style="grid-column: 1 / -1;">
                <h3>Gagal memuat data katalog</h3>
                <p>${escapeHtml(error.message || 'Terjadi kesalahan saat menghubungi server.')}</p>
            </div>
        `;
    }
}

async function loadUserCollection() {
    const token = getStoredToken();
    const user = getStoredUser();

    if (!token || !user?.id) {
        collectionSectionEl.classList.add('hidden');
        collectionIds = new Set();
        return;
    }

    collectionSectionEl.classList.remove('hidden');
    renderAlert(collectionAlertEl, null, '');
    collectionStatusEl.textContent = 'Memuat koleksi pribadi Anda...';
    renderSkeletons(collectionGridEl, 3);

    try {
        const result = await apiFetch(`/users/${user.id}/collection`);
        const items = Array.isArray(result?.data?.collection) ? result.data.collection : [];
        collectionIds = new Set(items.map((item) => item.id));
        collectionStatusEl.textContent = `${items.length} media tersimpan di koleksi ${user.name}.`;

        if (items.length === 0) {
            collectionGridEl.innerHTML = `
                <div class="empty-state" style="grid-column: 1 / -1;">
                    <h3>Koleksi masih kosong</h3>
                    <p>Klik tombol <strong>+ Koleksi</strong> pada kartu media di atas untuk menyimpannya di sini.</p>
                </div>
            `;
        } else {
            collectionGridEl.innerHTML = items
                .map(
                    (media) => `
                        <article class="media-card">
                            <div class="media-thumb-wrap">
                                ${buildMediaThumbnail(media)}
                                <span class="thumb-rating-badge">★ ${escapeHtml(Number(media.rating).toFixed(1))}</span>
                            </div>
                            <div class="media-body">
                                <div class="media-meta-row">
                                    <span class="tag tag-primary">${escapeHtml(media.media_type)}</span>
                                    <span class="tag">${escapeHtml(media.category)}</span>
                                </div>
                                <h3 class="media-title">${escapeHtml(media.title)}</h3>
                                <p class="media-genre">${escapeHtml(media.genre)}</p>
                                <div class="media-actions">
                                    <button type="button" class="btn btn-secondary btn-sm" data-action="detail" data-id="${media.id}">Detail</button>
                                    <button type="button" class="btn btn-danger btn-sm" data-action="remove-collection" data-id="${media.id}">Hapus</button>
                                </div>
                            </div>
                        </article>
                    `
                )
                .join('');
        }

        // Perbarui status tombol koleksi pada katalog utama
        if (catalogItems.length > 0) {
            renderCatalog(catalogItems);
        }
    } catch (error) {
        if (error.status === 401) return; // Sudah ditangani handleExpiredSession()
        collectionStatusEl.textContent = 'Gagal memuat koleksi.';
        renderAlert(collectionAlertEl, 'error', error.message || 'Gagal memuat koleksi pengguna.');
    }
}

async function openMediaDetail(mediaId) {
    detailModalEl.classList.remove('hidden');
    detailModalTitleEl.textContent = 'Memuat detail...';
    detailModalBodyEl.innerHTML = `
        <div class="loading-box">
            <span class="spinner spinner-lg"></span>
            <span>Mengambil detail media dari API...</span>
        </div>
    `;

    try {
        const result = await apiFetch(`/media/${mediaId}`, { skipAuthRedirect: true });
        const media = result?.data;
        if (!media) {
            throw new Error('Data media tidak ditemukan.');
        }

        detailModalTitleEl.textContent = media.title;

        const specificItems =
            media.media_type === 'Streaming Video'
                ? `
                    <div class="detail-item"><span>Studio</span><strong>${escapeHtml(media.studio || '-')}</strong></div>
                    <div class="detail-item"><span>Total Episode</span><strong>${escapeHtml(media.total_episodes || '-')}</strong></div>
                    <div class="detail-item"><span>Durasi / Episode</span><strong>${media.duration_minutes ? `${escapeHtml(media.duration_minutes)} menit` : '-'}</strong></div>
                `
                : `
                    <div class="detail-item"><span>Penulis</span><strong>${escapeHtml(media.author || '-')}</strong></div>
                    <div class="detail-item"><span>Total Chapter</span><strong>${escapeHtml(media.total_chapters || '-')}</strong></div>
                    <div class="detail-item"><span>Penerbit</span><strong>${escapeHtml(media.publisher || '-')}</strong></div>
                `;

        detailModalBodyEl.innerHTML = `
            <div class="media-thumb-wrap" style="border-radius: 12px; margin-bottom: 1rem;">
                ${buildMediaThumbnail(media)}
            </div>
            ${
                media.thumbnail_url
                    ? `<p style="margin: 0 0 0.85rem;"><a href="${escapeHtml(media.thumbnail_url)}" target="_blank" rel="noopener noreferrer" class="thumb-url-link">URL Thumbnail API: ${escapeHtml(media.thumbnail_url)} ↗</a></p>`
                    : ''
            }
            <p style="margin: 0 0 1rem; color: var(--text-soft);">${escapeHtml(media.synopsis)}</p>
            <div class="detail-grid">
                <div class="detail-item"><span>Jenis Layanan</span><strong>${escapeHtml(media.media_type)}</strong></div>
                <div class="detail-item"><span>Kategori</span><strong>${escapeHtml(media.category)}</strong></div>
                <div class="detail-item"><span>Genre</span><strong>${escapeHtml(media.genre)}</strong></div>
                <div class="detail-item"><span>Tahun Rilis &amp; Rating</span><strong>${escapeHtml(media.release_year)} • ★ ${escapeHtml(Number(media.rating).toFixed(1))}</strong></div>
                ${specificItems}
                <div class="detail-item"><span>Disimpan Oleh</span><strong>${escapeHtml(media.users_count ?? 0)} pengguna</strong></div>
                ${
                    media.creator
                        ? `<div class="detail-item"><span>Diunggah Oleh</span><strong>${escapeHtml(media.creator.name)} (${escapeHtml(media.creator.role)})</strong></div>`
                        : ''
                }
            </div>
        `;
    } catch (error) {
        detailModalTitleEl.textContent = 'Gagal Memuat Detail';
        detailModalBodyEl.innerHTML = `<div class="alert alert-error"><span class="alert-badge">Gagal</span><span>${escapeHtml(error.message)}</span></div>`;
    }
}

async function handleCollectionToggle(action, mediaId, button) {
    const user = getStoredUser();

    setButtonLoading(button, true, action === 'add-collection' ? 'Menyimpan...' : 'Menghapus...');

    try {
        // Apabila user belum login atau token dihapus di DevTools, tetap hit endpoint terproteksi
        // agar backend menolak dengan 401 dan apiFetch mengarahkan ke login dengan pesan sesi berakhir.
        if (!user?.id) {
            await apiFetch('/auth/me');
            return;
        }

        if (action === 'add-collection') {
            const result = await apiFetch(`/users/${user.id}/collection`, {
                method: 'POST',
                body: JSON.stringify({ media_id: Number(mediaId) }),
            });
            showToast(result?.message || 'Berhasil ditambahkan ke koleksi.', 'success');
        } else {
            const result = await apiFetch(`/users/${user.id}/collection/${mediaId}`, {
                method: 'DELETE',
            });
            showToast(result?.message || 'Berhasil dihapus dari koleksi.', 'success');
        }

        await loadUserCollection();
    } catch (error) {
        if (error.status === 401) return; // Sudah redirect via handleExpiredSession()
        if (error.status === 403) {
            renderAlert(homeAlertEl, 'error', error.message || 'Anda tidak memiliki izin untuk aksi ini.');
        } else if (error.status === 409 || error.status === 422 || error.status === 404) {
            showToast(error.message, 'warning');
        } else {
            showToast(error.message || 'Gagal memperbarui koleksi.', 'error');
        }
    } finally {
        setButtonLoading(button, false);
    }
}

// Event Listeners
filterForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    setButtonLoading(filterSubmitBtn, true, 'Mencari...');
    try {
        await loadCatalog();
    } finally {
        setButtonLoading(filterSubmitBtn, false);
    }
});

filterResetBtn.addEventListener('click', () => {
    filterForm.reset();
    loadCatalog();
});

refreshCatalogBtn.addEventListener('click', async () => {
    setButtonLoading(refreshCatalogBtn, true, 'Memuat...');
    try {
        await loadCatalog();
    } finally {
        setButtonLoading(refreshCatalogBtn, false);
    }
});

if (refreshCollectionBtn) {
    refreshCollectionBtn.addEventListener('click', async () => {
        setButtonLoading(refreshCollectionBtn, true, 'Memuat...');
        try {
            await loadUserCollection();
        } finally {
            setButtonLoading(refreshCollectionBtn, false);
        }
    });
}

if (checkSessionBtn) {
    checkSessionBtn.addEventListener('click', async () => {
        setButtonLoading(checkSessionBtn, true, 'Mengecek...');
        try {
            const result = await apiFetch('/auth/me');
            const activeUser = result?.user;
            showToast(
                `Sesi aktif: ${activeUser?.name} (${activeUser?.role}) — Token JWT valid.`,
                'success'
            );
        } catch (error) {
            if (error.status !== 401) {
                showToast(error.message || 'Gagal memverifikasi sesi.', 'error');
            }
        } finally {
            setButtonLoading(checkSessionBtn, false);
        }
    });
}

function handleGridClick(event) {
    const button = event.target.closest('button[data-action]');
    if (!button) return;

    const action = button.dataset.action;
    const mediaId = button.dataset.id;

    if (action === 'detail') {
        openMediaDetail(mediaId);
    } else if (action === 'add-collection' || action === 'remove-collection') {
        handleCollectionToggle(action, mediaId, button);
    }
}

mediaGridEl.addEventListener('click', handleGridClick);
collectionGridEl.addEventListener('click', handleGridClick);

closeDetailModalBtn.addEventListener('click', () => {
    detailModalEl.classList.add('hidden');
});

detailModalEl.addEventListener('click', (event) => {
    if (event.target === detailModalEl) {
        detailModalEl.classList.add('hidden');
    }
});

// Inisialisasi data halaman utama
async function initHomePage() {
    await loadCatalog();
    await loadUserCollection();
}

initHomePage();

