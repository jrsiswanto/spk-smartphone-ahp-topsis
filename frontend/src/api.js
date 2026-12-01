/**
 * Konfigurasi komunikasi HTTP terpusat antara Frontend React dan Backend PHP Native.
 * Secara otomatis menyisipkan header "Authorization: Bearer <token>" dari localStorage.
 */

export const BASE_URL =
  import.meta.env.VITE_API_BASE_URL || 'http://localhost/spk-smartphone/backend/api';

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

/**
 * Wrapper fetch() untuk seluruh endpoint JSON & FormData.
 */
export async function apiFetch(endpoint, options = {}) {
  const token = getToken();
  const isFormData = options.body instanceof FormData;

  const headers = {
    ...(isFormData ? {} : { 'Content-Type': 'application/json' }),
    ...(token ? { Authorization: `Bearer ${token}` } : {}),
    ...(options.headers || {}),
  };

  let res;
  try {
    res = await fetch(`${BASE_URL}/${endpoint}`, {
      ...options,
      headers,
    });
  } catch {
    throw new Error(
      'Tidak dapat terhubung ke server Backend PHP. Pastikan Apache & MySQL di XAMPP aktif dan folder backend berada di htdocs/spk-smartphone/backend.'
    );
  }

  let json = null;
  try {
    json = await res.json();
  } catch {
    throw new Error(`Respons server tidak valid (HTTP ${res.status}).`);
  }

  if (res.status === 401 && !endpoint.startsWith('auth.php?action=login')) {
    clearSession();
    window.location.href = '/login';
    throw new Error(json?.message || 'Sesi berakhir. Silakan login kembali.');
  }

  return { status: res.status, ...json };
}

/**
 * Mengunduh file CSV (Export Ranking atau Template Import) dengan Bearer Token.
 */
export async function downloadCsv(endpoint, fallbackFilename = 'export.csv') {
  const token = getToken();
  const res = await fetch(`${BASE_URL}/${endpoint}`, {
    method: 'GET',
    headers: token ? { Authorization: `Bearer ${token}` } : {},
  });

  if (!res.ok) {
    let msg = 'Gagal mengunduh file CSV.';
    try {
      const err = await res.json();
      if (err?.message) msg = err.message;
    } catch {
      // ignore
    }
    throw new Error(msg);
  }

  const blob = await res.blob();
  const disp = res.headers.get('Content-Disposition') || '';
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
