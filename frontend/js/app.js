const listEl = document.querySelector('#book-list');
const statusEl = document.querySelector('#status-message');
const paginationEl = document.querySelector('#pagination');
const formEl = document.querySelector('#book-form');
const authEl = document.querySelector('#auth-info');

// ---------- GET /api/books ----------
async function getBooks(page = 1) {
  statusEl.textContent = 'Memuat data...';
  try {
    const result = await apiFetch(`/books?page=${page}`);
    statusEl.textContent = result.data.length ? '' : 'Belum ada buku.';
    renderBooks(result.data);
    renderPagination(result.meta);
  } catch (error) {
    if (error.handled) return;
    listEl.replaceChildren();
    paginationEl.replaceChildren();
    // "Failed to fetch" = server mati / CORS, bukan error dari API
    statusEl.textContent = `Gagal memuat data: ${error.message}`;
  }
}

// DOM dibuat lewat textContent (bukan innerHTML) supaya judul berisi HTML tidak dieksekusi (XSS)
function renderBooks(books) {
  listEl.replaceChildren(...books.map(book => {
    const card = document.createElement('div');
    card.className = 'book-card';

    if (book.file_url) {
      const img = document.createElement('img');
      img.src = book.file_url;
      img.alt = book.title;
      card.append(img);
    }

    const title = document.createElement('h3');
    title.textContent = book.title;
    const author = document.createElement('p');
    author.textContent = book.author;

    const delBtn = document.createElement('button');
    delBtn.className = 'danger';
    delBtn.textContent = 'Hapus';
    delBtn.addEventListener('click', () => deleteBook(book.id));

    card.append(title, author, delBtn);
    return card;
  }));
}

function renderPagination(meta) {
  paginationEl.replaceChildren();
  if (meta.current_page > 1) {
    const prev = document.createElement('button');
    prev.textContent = 'Sebelumnya';
    prev.addEventListener('click', () => getBooks(meta.current_page - 1));
    paginationEl.append(prev);
  }
  if (meta.current_page < meta.last_page) {
    const next = document.createElement('button');
    next.textContent = 'Berikutnya';
    next.addEventListener('click', () => getBooks(meta.current_page + 1));
    paginationEl.append(next);
  }
}

// ---------- POST /api/books ----------
async function submitBook(event) {
  event.preventDefault();
  const submitBtn = formEl.querySelector('button[type="submit"]');
  submitBtn.disabled = true;           // cegah double-submit
  submitBtn.textContent = 'Menyimpan...';
  clearFieldErrors();

  try {
    await apiFetch('/books', { method: 'POST', body: new FormData(formEl) });
    formEl.reset();
    getBooks();                        // buku baru langsung muncul tanpa reload
  } catch (error) {
    if (error.handled) return;
    if (error.status === 422) {
      showFieldErrors(error.body.errors);   // pesan per field
    } else if (error.status === 403) {
      alert('Kamu tidak punya akses admin untuk menambah buku.');
    } else if (error.status === 401) {
      alert('Kamu belum login. Login sebagai admin dulu.');
    } else {
      alert(`Gagal menyimpan: ${error.message}`);
    }
  } finally {
    submitBtn.disabled = false;
    submitBtn.textContent = 'Simpan';
  }
}

function showFieldErrors(errors) {
  Object.entries(errors).forEach(([field, messages]) => {
    const el = formEl.querySelector(`#error-${field}`);
    if (el) el.textContent = messages[0];
  });
}

function clearFieldErrors() {
  formEl.querySelectorAll('[id^="error-"]').forEach(el => (el.textContent = ''));
}

// ---------- DELETE /api/books/{id} ----------
async function deleteBook(bookId) {
  if (!confirm('Yakin ingin menghapus buku ini? Tindakan ini tidak bisa dibatalkan.')) return; // batal = tanpa request

  try {
    await apiFetch(`/books/${bookId}`, { method: 'DELETE' });
    getBooks();
  } catch (error) {
    if (error.handled) return;
    if (error.status === 403) {
      alert('Kamu tidak punya akses untuk menghapus buku ini.');
    } else if (error.status === 401) {
      alert('Kamu belum login. Login sebagai admin dulu.');
    } else if (error.status === 404) {
      alert('Buku tidak ditemukan, mungkin sudah terhapus sebelumnya.');
      getBooks();
    } else {
      alert(`Gagal menghapus: ${error.message}`);
    }
  }
}

// ---------- Status login & logout ----------
function renderAuth() {
  authEl.replaceChildren();
  if (localStorage.getItem('token')) {
    const span = document.createElement('span');
    span.textContent = `Login sebagai ${localStorage.getItem('userRole')} `;
    const btn = document.createElement('button');
    btn.textContent = 'Logout';
    btn.addEventListener('click', logout);
    authEl.append(span, btn);
  } else {
    const a = document.createElement('a');
    a.href = 'login.html';
    a.textContent = 'Login admin';
    authEl.append(a);
  }
}

async function logout() {
  try {
    await apiFetch('/auth/logout', { method: 'POST' });
  } catch (_) {
    // token sudah tidak valid pun tetap dibersihkan di bawah
  } finally {
    localStorage.removeItem('token');
    localStorage.removeItem('userRole');
    window.location.href = 'login.html';
  }
}

formEl.addEventListener('submit', submitBook);
renderAuth();
getBooks();
