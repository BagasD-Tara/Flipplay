# Dokumentasi Endpoint REST API — FlipPlay

Base URL Lokal: `http://127.0.0.1:8000/api`  
Header Standar:
- `Accept: application/json` (wajib agar Laravel selalu mengembalikan JSON untuk error 401/403/422)
- `Authorization: Bearer <jwt_token>` (khusus endpoint yang membutuhkan autentikasi)
- `Content-Type: application/json` untuk body JSON, atau biarkan otomatis `multipart/form-data` saat menggunakan `FormData` untuk upload file.

---

## Daftar Lengkap Endpoint

| Method | Endpoint | Auth | Role | Deskripsi |
| :--- | :--- | :--- | :--- | :--- |
| `POST` | `/api/auth/register` | Tidak | Publik | Mendaftarkan pengguna baru (role selalu `user`, mengabaikan input role dari client) |
| `POST` | `/api/auth/login` | Tidak | Publik | Login menggunakan email & password; mengembalikan token JWT dan objek `user` |
| `GET` | `/api/auth/me` | Ya (Bearer) | `user`, `creator` | Mengambil profil pengguna yang sedang login berdasarkan token JWT |
| `POST` | `/api/auth/logout` | Ya (Bearer) | `user`, `creator` | Mengakhiri sesi dan memasukkan token JWT aktif ke blacklist |
| `GET` | `/api/media` | Tidak | Publik | Menampilkan daftar katalog media FlipPlay (query opsional: `title`/`search`, `category`, `available`) |
| `GET` | `/api/media/{id}` | Tidak | Publik | Menampilkan detail lengkap satu media termasuk `thumbnail_url`, `creator`, dan `users_count` |
| `POST` | `/api/media` | Ya (Bearer) | `creator` | Menambah media baru ke katalog (mendukung upload file `thumbnail`) |
| `PATCH` | `/api/media/{id}` | Ya (Bearer) | `creator` | Memperbarui data media (mendukung `POST` + `_method=PATCH` dengan `FormData`) |
| `DELETE` | `/api/media/{id}` | Ya (Bearer) | `creator` | Menghapus media beserta file thumbnail di disk `public` |
| `GET` | `/api/users` | Ya (Bearer) | `user`, `creator` | Menampilkan daftar pengguna FlipPlay beserta jumlah media di koleksinya |
| `GET` | `/api/users/{user}/collection` | Ya (Bearer) | `user`, `creator` | Menampilkan koleksi media pribadi milik seorang pengguna |
| `POST` | `/api/users/{user}/collection` | Ya (Bearer) | `user`, `creator` | Menambahkan media (`media_id`) ke koleksi pribadi pengguna |
| `DELETE` | `/api/users/{user}/collection/{media}` | Ya (Bearer) | `user`, `creator` | Menghapus media tertentu dari koleksi pribadi pengguna |
| `GET` | `/api/creator-studio/media` | Ya (Bearer) | `creator` | Menampilkan daftar konten di Creator Studio (query opsional: `mine=1`, `title`, `category`, `available`) |
| `POST` | `/api/creator-studio/media` | Ya (Bearer) | `creator` | Menambahkan konten baru di Creator Studio lengkap dengan upload `thumbnail` (`FormData`) |
| `GET` | `/api/creator-studio/media/{id}` | Ya (Bearer) | `creator` | Menampilkan detail satu konten di Creator Studio |
| `PATCH` | `/api/creator-studio/media/{id}` | Ya (Bearer) | `creator` | Mengubah data konten dan/atau mengganti thumbnail (gunakan `POST` + `_method=PATCH` untuk upload file) |
| `POST` | `/api/creator-studio/media/{id}/thumbnail` | Ya (Bearer) | `creator` | Endpoint khusus untuk mengunggah atau mengganti thumbnail konten (hapus file lama otomatis) |
| `DELETE` | `/api/creator-studio/media/{id}` | Ya (Bearer) | `creator` | Menghapus konten dari Creator Studio beserta file thumbnail di storage |

---

## Detail Format Request & Response

### 1. Autentikasi (`/api/auth/*`)

#### `POST /api/auth/register`
Request JSON:
```json
{
  "name": "Andi Wijaya",
  "username": "andi_wijaya",
  "email": "andi@flipplay.test",
  "password": "password123",
  "subscription_plan": "Free"
}
```
Response `201 Created`:
```json
{
  "message": "User registered successfully.",
  "user": {
    "id": 4,
    "name": "Andi Wijaya",
    "username": "andi_wijaya",
    "email": "andi@flipplay.test",
    "role": "user",
    "subscription_plan": "Free"
  }
}
```

#### `POST /api/auth/login`
Request JSON:
```json
{
  "email": "creator@flipplay.test",
  "password": "creator123"
}
```
Response `200 OK` *(perhatikan: `token` dan `user` berada langsung di root JSON, bukan dibungkus `data`)*:
```json
{
  "message": "Login successfully.",
  "user": {
    "id": 3,
    "name": "FlipPlay Creator",
    "username": "creator_flipplay",
    "email": "creator@flipplay.test",
    "role": "creator",
    "subscription_plan": "Creator"
  },
  "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
  "token_type": "bearer",
  "expires_in": 3600
}
```

---

### 2. Creator Studio & File Upload (`/api/creator-studio/media`)

#### `POST /api/creator-studio/media` (`multipart/form-data`)
Field yang didukung:
- Wajib: `title` (unik), `media_type` (`Streaming Video` | `Digital Reading`), `category`, `genre`, `release_year` (`1900..2100`), `rating` (`0..10`), `synopsis`.
- Opsional: `available` (`true`/`false`), `total_episodes`, `duration_minutes`, `studio` (untuk Streaming Video), `author`, `total_chapters`, `publisher` (untuk Digital Reading), `thumbnail` (file gambar `jpg, jpeg, png, webp`, maks. `2048 KB`).

Response `201 Created`:
```json
{
  "data": {
    "id": 7,
    "creator_id": 3,
    "title": "Attack on Titan",
    "media_type": "Streaming Video",
    "category": "Anime",
    "genre": "Action, Dark Fantasy",
    "release_year": 2013,
    "rating": 9.1,
    "synopsis": "Umat manusia bertahan di balik tembok raksasa.",
    "available": true,
    "total_episodes": 89,
    "duration_minutes": 24,
    "studio": "WIT Studio / MAPPA",
    "thumbnail_path": "thumbnails/abc123.png",
    "thumbnail_url": "http://127.0.0.1:8000/storage/thumbnails/abc123.png"
  },
  "message": "Konten berhasil dibuat di Creator Studio."
}
```

#### Update Konten dengan File (`POST /api/creator-studio/media/{id}` + `_method=PATCH`)
Karena PHP tidak mem-parsing body `multipart/form-data` untuk method `PATCH` secara native, frontend mengirim `FormData` via `POST` dengan tambahan field `_method=PATCH`. Jika field `thumbnail` tidak disertakan, file cover lama tetap dipertahankan.

---

## Kode Status HTTP yang Ditangani Frontend

| Status | Arti | Perilaku di Frontend FlipPlay |
| :--- | :--- | :--- |
| `200` / `201` | Berhasil | Menampilkan data terbaru tanpa reload manual & menampilkan notifikasi sukses |
| `401` | Unauthorized (token kosong, tidak valid, atau kedaluwarsa) | `apiFetch` otomatis menghapus sesi lokal (`token`, `userRole`, `user`) dan mengarahkan ke `login.html` dengan pesan sesi berakhir |
| `403` | Forbidden (role bukan `creator`) | Menampilkan pesan error 403 yang jelas tanpa membuat halaman crash |
| `404` | Not Found (data tidak ditemukan / sudah terhapus) | Menampilkan pesan notifikasi & menyegarkan daftar data |
| `409` | Conflict (media sudah ada di koleksi pengguna) | Menampilkan pesan peringatan tanpa crash |
| `422` | Unprocessable Entity (validasi gagal) | Menampilkan pesan error validasi spesifik di bawah masing-masing field form |

