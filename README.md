# FlipPlay — Platform Streaming Video & Digital Reading (Full-Stack Modul 6)

**FlipPlay** adalah aplikasi web layanan **Streaming Video** (Anime, Drama, Film) dan **Digital Reading** (Manga, Light Novel, Webtoon) yang mengintegrasikan **Frontend JavaScript murni** dengan **REST API Laravel** dilengkapi autentikasi **JWT**, kontrol akses berbasis peran (**RBAC**: `user` & `creator`), **Creator Studio** (CRUD + upload thumbnail `FormData`), **CORS**, serta koleksi pribadi pengguna.

---

## Teknologi yang Digunakan

- **Backend**: PHP 8.4, Laravel 12, MySQL, `php-open-source-saver/jwt-auth` (JWT Authentication), Laravel Storage (`public` disk), CORS Middleware.
- **Frontend**: HTML5, CSS3, Vanilla JavaScript (ES Modules), Fetch API (`apiFetch` terpusat), `FormData` (termasuk method spoofing `_method=PATCH`), LocalStorage & SessionStorage.
- **Pengujian & Dokumentasi**: PHPUnit Feature Tests, Postman Collection (`flipplay-api/postman/FlipPlay_API.postman_collection.json`).

---

## Struktur Folder

```text
Lab_web_PHP/
├── README.md                                  # Dokumentasi utama proyek (backend + frontend)
├── API.md                                     # Dokumentasi detail seluruh endpoint REST API
├── index.php                                  # Simulasi OOP PHP dasar (awal praktikum)
├── src/                                       # Model & service OOP PHP dasar (Media, VideoMedia, ReadingMedia, User)
├── flipplay-api/                              # Backend REST API Laravel (Modul 4, 5 & 6)
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/Api/
│   │   │   │   ├── AuthController.php         # Register, Login, Me, Logout (JWT)
│   │   │   │   ├── MediaController.php        # Katalog publik & mutasi media (creator)
│   │   │   │   ├── CreatorStudioController.php# CRUD Creator Studio + upload thumbnail
│   │   │   │   └── UserCollectionController.php# Manajemen koleksi pribadi pengguna
│   │   │   ├── Middleware/CheckRole.php       # Middleware RBAC (role:creator)
│   │   │   ├── Requests/                      # Validasi Form Request (422 JSON)
│   │   │   └── Resources/                     # MediaResource (thumbnail_url) & UserResource
│   │   └── Models/                            # User & Media (relasi belongsToMany & creator)
│   ├── config/cors.php                        # Konfigurasi CORS berbasis CORS_ALLOWED_ORIGINS
│   ├── database/
│   │   ├── migrations/                        # Skema tabel users, media, media_user
│   │   └── seeders/                           # FlipPlaySeeder & CreatorSeeder
│   ├── postman/
│   │   ├── FlipPlay_API.postman_collection.json # Postman Collection siap impor
│   │   ├── sample-thumbnail.png               # Sampel gambar valid untuk uji upload
│   │   └── invalid-file.txt                   # Sampel file non-gambar untuk uji validasi 422
│   ├── routes/api.php                         # Definisi seluruh route API
│   ├── tests/Feature/FlipPlayApiTest.php      # 10 automated feature tests (PHPUnit)
│   └── .env.example                           # Template environment variable backend
└── flipplay-frontend/                         # Frontend JavaScript Murni (Modul 6)
    ├── index.html                             # Halaman utama: katalog publik, detail & koleksi
    ├── login.html                             # Halaman login + tombol isi cepat akun demo
    ├── register.html                          # Halaman registrasi pengguna baru (role user)
    ├── creator-studio.html                    # Halaman Creator Studio (RBAC + route guard + upload)
    ├── css/
    │   └── styles.css                         # Desain antarmuka responsif & loading states
    └── js/
        ├── env.example.js                     # Template konfigurasi base URL API frontend
        ├── env.js                             # Konfigurasi base URL API aktif (lokal/prod)
        ├── config.js                          # Pembaca terpusat API_BASE_URL
        ├── api.js                             # Fungsi apiFetch terpusat, 401 handler, guard & logout
        ├── ui.js                              # Helper sanitasi anti-XSS, alert, toast, navbar role
        ├── home.js                            # Logika katalog, filter, detail & koleksi
        ├── login.js                           # Logika login JWT & penyimpanan token/role
        ├── register.js                        # Logika registrasi & error validasi 422 per field
        └── creator-studio.js                  # Logika CRUD Creator Studio & FormData upload
```

---

## Akun Demo (`user` dan `creator`)

Setelah menjalankan `php artisan migrate --seed`, akun demo berikut siap digunakan:

| Role          | Nama             | Email                   | Password      | Hak Akses                                                                                                      |
| :------------ | :--------------- | :---------------------- | :------------ | :------------------------------------------------------------------------------------------------------------- |
| **`creator`** | FlipPlay Creator | `creator@flipplay.test` | `creator123`  | Katalog publik, koleksi pribadi, **akses penuh Creator Studio** (tambah, ubah, hapus konten, upload thumbnail) |
| **`user`**    | Rina Pratama     | `rina@flipplay.test`    | `password123` | Katalog publik & koleksi pribadi (menu Creator Studio disembunyikan, akses ditolak 403/route guard)            |
| **`user`**    | Budi Santoso     | `budi@flipplay.test`    | `password123` | Katalog publik & koleksi pribadi                                                                               |

> Catatan: Pendaftaran baru melalui halaman `register.html` (`POST /api/auth/register`) selalu otomatis menetapkan role `user` di sisi backend.

---

## Cara Instalasi & Menjalankan Backend (`flipplay-api`)

1. Masuk ke folder backend:
   ```bash
   cd flipplay-api
   ```
2. Install dependency PHP:
   ```bash
   composer install
   ```
3. Salin file `.env.example` menjadi `.env`, lalu sesuaikan kredensial database MySQL (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) dan `CORS_ALLOWED_ORIGINS`:
   ```bash
   cp .env.example .env
   ```
4. Buat database MySQL bernama `flipplay_api` (misalnya melalui phpMyAdmin, TablePlus, atau MySQL CLI).
5. Generate application key dan JWT secret:
   ```bash
   php artisan key:generate
   php artisan jwt:secret
   ```
6. Jalankan migration beserta seeder akun demo & katalog awal:
   ```bash
   php artisan migrate --seed
   ```
7. Buat symbolic link agar file upload di `storage/app/public` dapat diakses publik via URL `/storage/...`:
   ```bash
   php artisan storage:link
   ```
8. Bersihkan cache konfigurasi (penting setelah mengubah `config/cors.php` atau `.env`):
   ```bash
   php artisan config:clear
   ```
9. Jalankan server backend Laravel:

   ```bash
   php artisan serve
   ```

   Backend akan berjalan di `http://127.0.0.1:8000` (API di `http://127.0.0.1:8000/api`).

10. _(Opsional)_ Jalankan automated feature tests untuk memverifikasi seluruh endpoint:
    ```bash
    php artisan test
    ```

---

## Cara Menjalankan Frontend (`flipplay-frontend`)

1. Pastikan konfigurasi `API_BASE_URL` di `flipplay-frontend/js/env.js` sudah mengarah ke backend (salin dari `js/env.example.js` bila belum ada):
   ```js
   window.APP_CONFIG = {
     API_BASE_URL: "http://127.0.0.1:8000/api",
   };
   ```
2. Jalankan folder `flipplay-frontend` menggunakan salah satu web server lokal berikut (jangan buka langsung dengan `file://` karena ES Modules & CORS membutuhkan origin HTTP):
   - **Opsi A — VS Code Live Server**: Klik kanan `flipplay-frontend/index.html` → **Open with Live Server** (`http://127.0.0.1:5500`).
   - **Opsi B — Python Built-in Server**:
     ```bash
     cd flipplay-frontend
     python3 -m http.server 5500
     ```
     Lalu buka `http://127.0.0.1:5500/index.html` di browser.
   - **Opsi C — PHP Built-in Server**:
     ```bash
     cd flipplay-frontend
     php -S 127.0.0.1:5500
     ```
   - **Opsi D — Node (`npx serve`)**:
     ```bash
     npx serve flipplay-frontend -l 5500
     ```
3. Pastikan origin frontend (contoh: `http://127.0.0.1:5500`) terdaftar pada `CORS_ALLOWED_ORIGINS` di `flipplay-api/.env` (sudah termasuk secara default di `config/cors.php`).

---

## Daftar Fitur & Cara Penggunaan

### 1. Autentikasi JWT (`register.html`, `login.html`, navbar)

- **Registrasi Akun Baru**: Buka `register.html` → isi **Nama Lengkap**, **Username** (opsional), **Email**, **Password** (min. 6 karakter), dan **Paket Langganan** (`Free`/`Premium`) → klik **Daftar Akun**. Role akun baru otomatis ditetapkan sebagai `user` di backend.
- **Login & Akun Demo Cepat**: Buka `login.html` → masukkan email & password (atau klik salah satu tombol akun demo `user`/`creator`) → klik **Masuk**. Token JWT dan informasi role disimpan oleh frontend untuk mengakses endpoint terproteksi.
- **Cek Sesi Aktif**: Setelah login, klik tombol **Cek Sesi** di navbar `index.html` untuk memverifikasi token JWT melalui `GET /api/auth/me`.
- **Logout**: Klik tombol **Logout** di navbar untuk membatalkan token JWT di backend (`POST /api/auth/logout`) dan menghapus sesi lokal.

### 2. Katalog Publik, Pencarian & Filter (`index.html`)

- Dapat diakses langsung tanpa login.
- Gunakan kolom **Cari Judul**, dropdown **Kategori** (`Anime`, `Drama`, `Manga`, `Light Novel`, `Film`, `Webtoon`), dan **Ketersediaan** (`Tersedia`/`Belum Tersedia`), lalu klik **Terapkan**.
- Klik **Reset** untuk menghapus filter atau **Muat Ulang Katalog** untuk mengambil data terbaru dari API.

### 3. Detail Media (Modal Detail di `index.html`)

- Klik tombol detail pada kartu media untuk membuka modal informasi lengkap: sinopsis, genre, tahun rilis, rating, cover/thumbnail, serta detail spesifik jenis layanan (`Streaming Video`: total episode, durasi, studio; `Digital Reading`: author, total chapter, penerbit).

### 4. Koleksi Pribadi Pengguna (`index.html` — wajib login)

- Setelah login, menu **Koleksi Saya** dan bagian **Koleksi Pribadi Saya** akan tampil.
- Tambahkan media dari katalog ke koleksi pribadi (`POST /api/users/{user}/collection`).
- Lihat daftar koleksi pribadi di bagian **Koleksi Pribadi Saya** (`GET /api/users/{user}/collection`) dan klik **Refresh Koleksi** untuk memperbarui.
- Hapus media dari koleksi pribadi melalui tombol hapus pada kartu koleksi (`DELETE /api/users/{user}/collection/{media}`).

### 5. Creator Studio & Upload Thumbnail (`creator-studio.html` — khusus role `creator`)

- **Kontrol Akses (RBAC & Route Guard)**: Menu **Creator Studio** hanya tampil untuk akun ber-role `creator`. Akses langsung oleh role `user` atau tamu akan ditolak (route guard frontend & HTTP `403` dari middleware `role:creator`).
- **Ringkasan & Filter**: Menampilkan statistik **Total Konten**, **Konten Tersedia**, dan **Memiliki Cover / Thumbnail**, dilengkapi pencarian judul dan checkbox **Hanya konten saya**.
- **Tambah Konten Baru**: Isi formulir di panel kiri (field otomatis menyesuaikan pilihan **Jenis Layanan**: `Streaming Video` atau `Digital Reading`), opsional pilih file gambar cover (`jpg`, `jpeg`, `png`, `webp`, maks. 2 MB), lalu klik **Simpan Konten**. Error validasi backend (`422`) ditampilkan per field.
- **Edit Konten & Ganti Thumbnail**: Pilih aksi edit pada daftar konten untuk memuat data ke formulir (pengiriman file menggunakan `FormData` dengan method spoofing `_method=PATCH`), atau gunakan modal **Unggah Cover / Thumbnail** (`POST /api/creator-studio/media/{id}/thumbnail`). Klik **Batal Edit** untuk membatalkan perubahan.
- **Hapus Konten**: Hapus media beserta file thumbnail-nya di disk `public` (`DELETE /api/creator-studio/media/{id}`).

### 6. Simulasi OOP PHP Dasar (`index.php` & `src/`)

- Kode dasar OOP PHP (tahap awal praktikum) yang memodelkan entitas `Media`, `VideoMedia`, `ReadingMedia`, dan `User`. Dapat dijalankan terpisah dengan `php -S 127.0.0.1:8080` dari folder root.

---

## Ringkasan Dokumentasi Endpoint API

Dokumentasi lengkap beserta contoh payload & respons tersedia di [`API.md`](./API.md).

| Method   | Endpoint                                   | Auth        | Role              | Deskripsi                                                                     |
| :------- | :----------------------------------------- | :---------- | :---------------- | :---------------------------------------------------------------------------- |
| `POST`   | `/api/auth/register`                       | Tidak       | Publik            | Mendaftarkan akun pengguna baru (role otomatis `user`)                        |
| `POST`   | `/api/auth/login`                          | Tidak       | Publik            | Verifikasi kredensial & mengembalikan token JWT + data user                   |
| `GET`    | `/api/auth/me`                             | Ya (Bearer) | `user`, `creator` | Mengambil profil pengguna yang sedang terautentikasi                          |
| `POST`   | `/api/auth/logout`                         | Ya (Bearer) | `user`, `creator` | Mengakhiri sesi & memasukkan token JWT ke blacklist                           |
| `GET`    | `/api/media`                               | Tidak       | Publik            | Menampilkan katalog media FlipPlay (filter `title`, `category`, `available`)  |
| `GET`    | `/api/media/{id}`                          | Tidak       | Publik            | Menampilkan detail satu media beserta `thumbnail_url` & relasi                |
| `POST`   | `/api/media`                               | Ya (Bearer) | `creator`         | Menambah media ke katalog (mendukung upload `thumbnail` via `FormData`)       |
| `PATCH`  | `/api/media/{id}`                          | Ya (Bearer) | `creator`         | Memperbarui data media (mendukung `_method=PATCH` + upload `thumbnail`)       |
| `DELETE` | `/api/media/{id}`                          | Ya (Bearer) | `creator`         | Menghapus media beserta file thumbnail di storage                             |
| `GET`    | `/api/users`                               | Ya (Bearer) | `user`, `creator` | Menampilkan daftar pengguna beserta jumlah koleksinya                         |
| `GET`    | `/api/users/{user}/collection`             | Ya (Bearer) | `user`, `creator` | Menampilkan koleksi media pribadi milik pengguna                              |
| `POST`   | `/api/users/{user}/collection`             | Ya (Bearer) | `user`, `creator` | Menambahkan media ke koleksi pribadi pengguna                                 |
| `DELETE` | `/api/users/{user}/collection/{media}`     | Ya (Bearer) | `user`, `creator` | Menghapus media dari koleksi pribadi pengguna                                 |
| `GET`    | `/api/creator-studio/media`                | Ya (Bearer) | `creator`         | Menampilkan daftar konten Creator Studio (filter `mine`, `title`, `category`) |
| `POST`   | `/api/creator-studio/media`                | Ya (Bearer) | `creator`         | Membuat konten baru di Creator Studio (+ upload `thumbnail` via `FormData`)   |
| `GET`    | `/api/creator-studio/media/{id}`           | Ya (Bearer) | `creator`         | Menampilkan detail satu konten Creator Studio                                 |
| `PATCH`  | `/api/creator-studio/media/{id}`           | Ya (Bearer) | `creator`         | Memperbarui konten Creator Studio (mendukung `POST` + `_method=PATCH` + file) |
| `POST`   | `/api/creator-studio/media/{id}/thumbnail` | Ya (Bearer) | `creator`         | Mengunggah atau mengganti thumbnail konten ke disk `public`                   |
| `DELETE` | `/api/creator-studio/media/{id}`           | Ya (Bearer) | `creator`         | Menghapus konten dari Creator Studio beserta file thumbnail-nya               |

---

## Postman Collection

Koleksi Postman siap pakai tersedia di:

- `flipplay-api/postman/FlipPlay_API.postman_collection.json`
- File uji upload: `flipplay-api/postman/sample-thumbnail.png` (valid) dan `flipplay-api/postman/invalid-file.txt` (uji validasi 422).

Impor file JSON tersebut ke Postman, pastikan variabel `base_url` bernilai `http://127.0.0.1:8000`, lalu jalankan request dari folder **1. Auth (JWT)** hingga **4. Creator Studio & File Upload**.

---
