# CODELAB-4-WEB — REST API Peminjaman Buku Perpustakaan

Repository ini berisi starter project REST API sistem perpustakaan menggunakan Laravel. Tugas codelab ini adalah melengkapi kemampuan API agar anggota perpustakaan (Member) dapat meminjam dan mengembalikan buku (Book) melalui endpoint yang disediakan.

## Requirement

- PHP 8.2 atau lebih tinggi
- Composer
- MySQL (aktif via Laragon/XAMPP)

## Setup Awal

Jalankan langkah berikut secara berurutan setelah clone repository:

```bash
git clone https://github.com/nisrinan/CODELAB-4-WEB.git
cd CODELAB-4-WEB
composer install
cp .env.example .env
php artisan key:generate
```

Sesuaikan konfigurasi database di file `.env` (DB_DATABASE, DB_USERNAME, DB_PASSWORD), lalu jalankan:

```bash
php artisan migrate --seed
```

Perintah ini akan membuat seluruh struktur table sekaligus mengisi data dummy member melalui seeder yang sudah disiapkan. Data dummy ini diperlukan karena endpoint borrow-book dan return-book membutuhkan `{id}` member yang valid — tanpa seeder, tabel members masih kosong dan tidak ada ID yang bisa dites.

Jalankan development server:

```bash
php artisan serve
```

## Tugas yang Harus Dilengkapi

Beberapa bagian kode telah dibuat dalam bentuk rumpang, ditandai komentar `TODO`. Lengkapi bagian yang masih rumpang tersebut menggunakan konsep Eloquent ORM, Relationship, dan API Resource.

**Perhatian:** `routes/api.php` yang tersedia saat ini hanya mendaftarkan `Route::apiResource()` untuk `books` dan `members`. Method `borrowBook()` dan `returnBook()` di `MemberController` tidak akan bisa diakses tanpa route tambahan. Tambahkan route berikut secara manual:

```php
Route::post('/members/{member}/borrow-book', [MemberController::class, 'borrowBook']);
Route::patch('/members/{member}/return-book/{book}', [MemberController::class, 'returnBook']);
```

## Referensi Kode yang Sudah Lengkap

Gunakan file-file berikut sebagai contoh format penulisan (tidak perlu diubah):

| File | Kegunaan sebagai referensi |
|---|---|
| `app/Models/Book.php` | Penulisan relasi belongsTo |
| `app/Http/Controllers/BookController.php` | CRUD Controller standar |
| `app/Http/Requests/StoreBookRequest.php` | Form Request dengan aturan berbeda untuk POST/PATCH |
| `app/Http/Resources/BookResource.php` | Format API Resource dengan whenLoaded |

## Pengujian (Postman)

Jika implementasi dilakukan dengan benar, alur pengujian berikut harus berjalan sesuai ekspektasi:

| Method | Endpoint | Body | Hasil yang Diharapkan |
|---|---|---|---|
| POST | `/api/members/{id}/borrow-book` | `{ "book_id": 1 }` | Buku berhasil dipinjam, `is_available` menjadi `false` |
| GET | `/api/members/{id}` | - | Menampilkan data member beserta daftar buku yang sedang dipinjam |
| PATCH | `/api/members/{id}/return-book/{book_id}` | - | Buku berhasil dikembalikan, `is_available` menjadi `true`, `member_id` menjadi `null` |

Gunakan `php artisan route:list` untuk memverifikasi seluruh route sudah terdaftar dengan benar sebelum pengujian.

## Troubleshooting

**Data member duplikat setelah migrate --seed dijalankan berkali-kali**

Jika perlu mengulang setup dari awal, gunakan perintah berikut, bukan `migrate --seed` saja:

```bash
php artisan migrate:fresh --seed
```

Perintah ini akan menghapus seluruh table dan data terlebih dahulu sebelum diisi ulang dari nol, sehingga tidak ada data dummy yang dobel.

**Route borrowBook/returnBook mengembalikan 404**

Pastikan route tambahan (lihat bagian Tugas yang Harus Dilengkapi) sudah didaftarkan di `routes/api.php`, lalu cek dengan `php artisan route:list` untuk memastikan route benar-benar terbaca.

**Perubahan pada file .env tidak terlihat efeknya**

Bersihkan cache konfigurasi dengan:

```bash
php artisan config:clear
```


---

# Modul 5 — JWT, Middleware, RBAC & File Upload (Codelab 1–4)

Melanjutkan project Modul 4. Ringkasan: autentikasi JWT, route public/protected, role `admin`/`user`, dan upload cover buku.

## Setup tambahan (jalankan berurutan)

```bash
composer install
composer require php-open-source-saver/jwt-auth
php artisan vendor:publish --provider="PHPOpenSourceSaver\JWTAuth\Providers\LaravelServiceProvider"
php artisan jwt:secret
php artisan migrate
php artisan db:seed --class=AdminSeeder
php artisan storage:link
php artisan config:clear
php artisan serve
```

Akun admin dari seeder: `admin@gmail.com` / `admin12345`.
Gunakan `php artisan migrate:fresh --seed` untuk mengulang dari awal (data member dan admin dibuat ulang).

## Hak akses endpoint (hasil analisis Codelab 3)

| Endpoint | Tanpa token | user | admin | Alasan |
|---|:-:|:-:|:-:|---|
| `POST /api/auth/register`, `POST /api/auth/login` | ✔ | ✔ | ✔ | Belum punya token |
| `GET /api/books`, `GET /api/books/{id}` | ✔ | ✔ | ✔ | Katalog boleh dilihat siapa saja |
| `POST/PATCH/DELETE /api/books` | ✖ 401 | ✖ 403 | ✔ | Mengubah data katalog |
| `GET/POST/PATCH/DELETE /api/members` | ✖ 401 | ✖ 403 | ✔ | Data member dikelola pengelola |
| `POST /api/members/{id}/borrow-book` | ✖ 401 | ✔ | ✔ | Aktivitas harian anggota |
| `PATCH /api/members/{id}/return-book/{book}` | ✖ 401 | ✔ | ✔ | Aktivitas harian anggota |
| `GET /api/auth/me`, `POST /api/auth/logout` | ✖ 401 | ✔ | ✔ | Butuh identitas pengguna |

401 = belum login (ditolak `auth:api`). 403 = sudah login tetapi role tidak berhak (ditolak `role:admin`).

## File yang ditambah/diubah di Modul 5

| Codelab | File |
|---|---|
| 1 JWT | `app/Models/User.php`, `app/Http/Controllers/AuthController.php`, `app/Http/Requests/RegisterRequest.php`, `app/Http/Requests/LoginRequest.php`, `config/auth.php` (guard `api`) |
| 2 Route | `routes/api.php`, `bootstrap/app.php` (error JSON) |
| 3 RBAC | `database/migrations/2026_11_30_000001_add_role_to_users_table.php`, `database/seeders/AdminSeeder.php`, `database/seeders/DatabaseSeeder.php`, `app/Http/Middleware/CheckRole.php`, `bootstrap/app.php` (alias `role`), `app/Http/Controllers/MemberController.php` + `app/Http/Requests/StoreMemberRequest.php` (store/update/destroy) |
| 4 Upload | `database/migrations/2026_11_30_000002_add_file_path_to_books_table.php`, `app/Models/Book.php`, `app/Http/Requests/StoreBookRequest.php`, `app/Http/Resources/BookResource.php`, `app/Http/Controllers/BookController.php` |
| 5 CORS | `config/cors.php` |

`config/jwt.php` dibuat oleh perintah `vendor:publish` (tidak ikut di zip).

## Pengujian (Postman)

Import `postman/CODELAB5.postman_collection.json`, jalankan **Run collection**. Token admin dan user tersimpan otomatis ke variabel koleksi setelah request login.
Request di folder **7** butuh file yang dipilih manual, jadi jalankan satu per satu (hilangkan centangnya saat Run collection).

Upload file lewat Postman: Body → **form-data**, key `file_path` bertipe **File**. Untuk mengganti cover gunakan `POST` + field `_method` = `PATCH` (PHP tidak membaca file pada request PATCH multipart).

## Troubleshooting Modul 5

- **`Secret is not set` / `JWT_SECRET`**: jalankan `php artisan jwt:secret`, lalu `php artisan config:clear`.
- **`Driver [jwt] is not supported`**: package belum terpasang, atau `config/auth.php` belum berisi guard `api`.
- **Error saat logout / token blacklist**: pastikan cache berfungsi. Jika memakai `CACHE_STORE=database`, tabel `cache` harus ada (`php artisan migrate`). Alternatifnya `CACHE_STORE=file`.
- **Upload gagal 413**: ukuran file melebihi `post_max_size` / `upload_max_filesize` di `php.ini`.
- **Gambar tidak bisa dibuka lewat `file_url`**: jalankan `php artisan storage:link`.

---

## Modul 6 — Frontend (JavaScript murni)

Folder: `frontend/`

| File | Isi |
|---|---|
| `frontend/js/api.js` | `API_BASE_URL` (satu variabel) dan `apiFetch` (base URL, token, cek `response.ok`, 401) |
| `frontend/js/app.js` | GET katalog + loading + pagination, POST + error 422 per field, DELETE + konfirmasi, logout |
| `frontend/js/login.js` | Login, simpan `token` dan `userRole` di localStorage |
| `frontend/index.html`, `login.html` | Halaman katalog/form dan halaman login |

### Cara menjalankan
1. Backend: `php artisan serve` (alamat default `http://127.0.0.1:8000`).
2. Buka folder `frontend/` di VS Code, klik kanan `index.html` → **Open with Live Server** (`http://127.0.0.1:5500`).
3. Untuk tambah/hapus buku, klik **Login admin** (`admin@gmail.com` / `admin12345`).
4. Jika backend pindah alamat, ubah `API_BASE_URL` di `frontend/js/api.js`.

CORS: `config/cors.php` memakai `allowed_origins => ['*']` (cukup untuk lokal; di production ganti ke domain frontend).
