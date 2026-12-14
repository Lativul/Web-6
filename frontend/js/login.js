const loginForm = document.querySelector('#login-form');
const loginStatus = document.querySelector('#login-status');

// Sengaja pakai fetch biasa, bukan apiFetch: saat login belum ada token,
// dan 401 di sini berarti "email/password salah", bukan "sesi berakhir".
async function login(email, password) {
  const response = await fetch(`${API_BASE_URL}/auth/login`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
    body: JSON.stringify({ email, password }),
  });
  const result = await response.json();
  if (!response.ok) throw new Error(result.message || 'Login gagal');

  // respons auth tidak dibungkus "data": langsung result.token & result.user
  localStorage.setItem('token', result.token);
  localStorage.setItem('userRole', result.user.role);
}

loginForm.addEventListener('submit', async event => {
  event.preventDefault();
  const btn = loginForm.querySelector('button[type="submit"]');
  btn.disabled = true;
  loginStatus.textContent = 'Memproses...';
  try {
    await login(loginForm.email.value, loginForm.password.value);
    window.location.href = 'index.html';
  } catch (error) {
    loginStatus.textContent = error.message;
  } finally {
    btn.disabled = false;
  }
});
