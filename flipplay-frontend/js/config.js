/**
 * Konfigurasi terpusat Base URL API FlipPlay.
 * Membaca nilai dari window.APP_CONFIG (js/env.js) agar tidak di-hardcode
 * di setiap file JavaScript.
 */
const rawBaseUrl =
    (typeof window !== 'undefined' && window.APP_CONFIG && window.APP_CONFIG.API_BASE_URL) ||
    'http://127.0.0.1:8000/api';

export const API_BASE_URL = rawBaseUrl.replace(/\/+$/, '');

