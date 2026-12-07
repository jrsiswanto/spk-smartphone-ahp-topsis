/**
 * Konfigurasi komunikasi HTTP terpusat antara Frontend React dan Backend PHP Native.
 * Secara otomatis menyisipkan header "Authorization: Bearer <token>" dari localStorage.
 */

export const BASE_URL =
  import.meta.env.VITE_API_BASE_URL ||
  'http://localhost/spk-smartphone-ahp-topsis/backend/api';

export function resolveBackendAsset(path) {
  if (!path) return '';
  if (/^https?:\/\//i.test(path)) return path;
  return new URL(`../${String(path).replace(/^\/+/, '')}`, `${BASE_URL}/`).href;
}

const TOKEN_KEY = 'spk_api_token';
const USER_KEY = 'spk_user';

export function getToken() {
  return localStorage.getItem(TOKEN_KEY);
}

export function getStoredUser() {
  try {
    const raw = localStorage.getItem(USER_KEY);
    return raw ? JSON.parse(raw) : null;
  } catch {
    return null;
  }
}

export function setSession(token, user) {
  if (token) localStorage.setItem(TOKEN_KEY, token);
  if (user) localStorage.setItem(USER_KEY, JSON.stringify(user));
}

export function updateStoredUser(user) {
  if (user) localStorage.setItem(USER_KEY, JSON.stringify(user));
}

export function clearSession() {
  localStorage.removeItem(TOKEN_KEY);
  localStorage.removeItem(USER_KEY);
}

import axios from 'axios';

const http = axios.create({ baseURL: `${BASE_URL}/`, timeout: 30000 });

/** Wrapper Axios untuk seluruh endpoint JSON & FormData. */
export async function apiFetch(endpoint, options = {}) {
  const token = getToken();
  const isFormData = typeof FormData !== 'undefined' && options.body instanceof FormData;
  const headers = {
    ...(!isFormData ? { 'Content-Type': 'application/json' } : {}),
    ...(token ? { Authorization: `Bearer ${token}` } : {}),
    ...(options.headers || {}),
  };
  try {
    const response = await http.request({
      url: endpoint,
      method: options.method || 'GET',
      data: options.body,
      headers,
      signal: options.signal,
    });
    return { status: response.status, ...response.data };
  } catch (error) {
    if (error.response?.status === 401 && !endpoint.startsWith('auth.php?action=login')) {
      clearSession();
      window.location.href = '/login';
    }
    if (!error.response) {
      throw new Error('Tidak dapat terhubung ke server Backend PHP. Pastikan Apache & MySQL di XAMPP aktif.');
    }
    if (error.response.data && typeof error.response.data === 'object') {
      return { status: error.response.status, ...error.response.data };
    }
    throw new Error(`Respons server tidak valid (HTTP ${error.response.status}).`);
  }
}

/** Unduh CSV melalui Axios agar autentikasi tetap memakai konfigurasi terpusat. */
export async function downloadCsv(endpoint, fallbackFilename = 'export.csv') {
  const token = getToken();
  let response;
  try {
    response = await http.get(endpoint, {
      responseType: 'blob',
      headers: token ? { Authorization: `Bearer ${token}` } : {},
    });
  } catch (error) {
    if (error.response?.status === 401) {
    clearSession();
    window.location.href = '/login';
    }
    const data = error.response?.data;
    let message = 'Gagal mengunduh file CSV.';
    if (data instanceof Blob) {
      try { message = JSON.parse(await data.text()).message || message; } catch { /* ignore */ }
    }
    throw new Error(message);
  }
  const blob = response.data;
  const disp = response.headers['content-disposition'] || '';
  const match = disp.match(/filename="?([^"]+)"?/i);
  const filename = match ? match[1] : fallbackFilename;

  const url = window.URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = filename;
  document.body.appendChild(a);
  a.click();
  a.remove();
  window.URL.revokeObjectURL(url);
}

/**
 * Helper format angka & mata uang Indonesia
 */
export function formatRupiah(value) {
  if (value === null || value === undefined || Number.isNaN(Number(value))) return '-';
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(Number(value));
}

export function formatNumber(value, decimals = 6) {
  if (value === null || value === undefined || Number.isNaN(Number(value))) return '-';
  return Number(value).toFixed(decimals);
}

export function formatTanggal(dateStr) {
  if (!dateStr) return '-';
  const d = new Date(dateStr.replace(' ', 'T'));
  if (Number.isNaN(d.getTime())) return dateStr;
  return d.toLocaleString('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
}
