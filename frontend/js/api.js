// Konfigurasi terpusat: SATU variabel base URL dan SATU fungsi apiFetch.
// Saat pindah server (misal ke Codespaces/production), cukup ubah baris di bawah ini.
const API_BASE_URL = 'http://127.0.0.1:8000/api';

function handleExpiredSession() {
  localStorage.removeItem('token');
  localStorage.removeItem('userRole');
  alert('Sesi kamu telah berakhir, silakan login kembali.');
  window.location.href = 'login.html';
}

// Pembungkus semua request: base URL, header Authorization, cek response.ok.
async function apiFetch(endpoint, options = {}) {
  const token = localStorage.getItem('token');
  const headers = { Accept: 'application/json', ...options.headers };

  // FormData: jangan isi Content-Type manual (browser mengisi boundary sendiri)
  if (options.body && !(options.body instanceof FormData)) {
    headers['Content-Type'] = 'application/json';
  }
  if (token) {
    headers['Authorization'] = `Bearer ${token}`;
  }

  const response = await fetch(`${API_BASE_URL}${endpoint}`, { ...options, headers });

  // 401 di luar proses login = token tidak valid / kedaluwarsa
  if (response.status === 401 && token) {
    handleExpiredSession();
    const expired = new Error('Sesi berakhir, silakan login ulang.');
    expired.status = 401;
    expired.handled = true; // sudah ditangani global, catch di pemanggil tidak perlu alert lagi
    throw expired;
  }

  if (!response.ok) {
    const errorBody = await response.json().catch(() => null);
    const error = new Error(errorBody?.message || 'Terjadi kesalahan pada server');
    error.status = response.status;
    error.body = errorBody;
    throw error;
  }

  if (response.status === 204) return null;
  return response.json();
}
