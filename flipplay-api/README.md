# FlipPlay REST API (Backend Laravel)

Backend REST API untuk aplikasi **FlipPlay** (Streaming Video & Digital Reading) yang dibangun menggunakan **Laravel 12**, **MySQL**, **JWT Authentication**, **RBAC (`user` & `creator`)**, **Creator Studio**, **File Upload (`public` storage)**, dan **CORS**.

> Dokumentasi lengkap integrasi frontend + backend tersedia di [`../README.md`](../README.md) dan daftar detail seluruh endpoint tersedia di [`../API.md`](../API.md).

## Fitur Utama

- Autentikasi **JWT** (`register`, `login`, `me`, `logout` dengan blacklist token).
- Katalog publik media beserta filter (`title`, `category`, `available`) dan detail media.
- Manajemen koleksi pribadi pengguna terproteksi JWT.
- **Creator Studio** terproteksi **RBAC (`role:creator`)**: CRUD media + upload thumbnail via `FormData` ke disk `public`.
- Validasi Form Request JSON (`422`) dan konfigurasi **CORS** berbasis `.env`.

## Instalasi & Menjalankan Server

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
php artisan migrate --seed
php artisan storage:link
php artisan config:clear
php artisan serve
```

## Akun Demo

| Role | Email | Password |
| :--- | :--- | :--- |
| `creator` | `creator@flipplay.test` | `creator123` |
| `user` | `rina@flipplay.test` | `password123` |
| `user` | `budi@flipplay.test` | `password123` |

## Pengujian

- **PHPUnit Feature Tests**:
  ```bash
  php artisan test
  ```
- **Postman Collection**: impor [`postman/FlipPlay_API.postman_collection.json`](postman/FlipPlay_API.postman_collection.json).
