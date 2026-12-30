# Ibbien Media — Sistem Inventaris & Peminjaman Alat Media

Aplikasi monorepo untuk pengelolaan inventaris dan peminjaman peralatan media/dokumentasi (kamera, lensa, audio, lighting, tripod/gimbal, dan aksesoris) berbasis **Laravel REST API (`backend/`)** dan **Vue 3 SPA (`frontend/`)**.

## Struktur Project

```text
ibbien-media/
├── backend/     # Laravel REST API + Sanctum Authentication (PHP 8.3)
├── frontend/    # Vue 3 + Vite + Pinia + Vue Router + Tailwind CSS v4
├── .gitignore
└── README.md
```

## Akun Demo (Hasil Seeder)

| Role | Email | Password |
|------|-------|----------|
| **Admin** | `admin@ibbienmedia.local` | `password` |
| **Anggota** | `anggota@ibbienmedia.local` | `password` |
| **Anggota** | `raka@ibbienmedia.local` | `password` |

## Prasyarat

- PHP `>= 8.3` dengan ekstensi `pdo_sqlite` / `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`
- Composer `>= 2`
- Node.js `>= 20` & npm
- Opsional: Laragon MySQL (`ibbien_media`)

## Menjalankan Backend (Laravel)

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan storage:link
php artisan migrate:fresh --seed
php artisan serve
```

API berjalan di `http://127.0.0.1:8000` (health check: `GET http://127.0.0.1:8000/api/health`).

> Secara default backend menggunakan **MySQL Laragon** (`127.0.0.1:3306`, database `ibbien_media`, user `root`, password kosong). Pastikan service MySQL di Laragon berjalan dan database `ibbien_media` sudah dibuat.

### Konfigurasi Database (`backend/.env`)

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ibbien_media
DB_USERNAME=root
DB_PASSWORD=
```

> Untuk pengujian otomatis (`php artisan test`), Laravel menggunakan SQLite `:memory:` sesuai `backend/phpunit.xml` agar data pada MySQL `ibbien_media` tetap aman.

## Menjalankan Frontend (Vue 3)

Buka terminal baru:

```bash
cd frontend
npm install
npm run dev
```

Aplikasi web berjalan di `http://localhost:5173`. Request ke `/api` dan `/storage` otomatis diteruskan (proxy) ke backend Laravel `http://127.0.0.1:8000`.

## Testing & Build

- **Test Backend (Feature Test):**
  ```bash
  cd backend
  php artisan test
  ```
- **Build Produksi Frontend:**
  ```bash
  cd frontend
  npm run build
  ```

## Alur Peminjaman Alat

1. **Anggota** memilih satu atau beberapa alat ke **keranjang peminjaman**, menentukan jumlah unit & jadwal, dan mengajukan dalam satu transaksi (`pending`).
   - Untuk **Lembaga Luar (Eksternal)**, peminjam wajib mengisi nama lembaga/instansi dan mengunggah **surat permohonan peminjaman** (PDF/JPG/PNG, maks. 5 MB).
2. **Admin** meninjau pengajuan di panel `/admin/peminjaman`:
   - **Setujui** (`approved`) — alat siap diambil.
   - **Tolak** (`rejected`) — stok seluruh alat otomatis dikembalikan.
   - **Tandai Diambil** (`borrowed`) — alat sedang digunakan peminjam.
   - **Tandai Dikembalikan** (`returned`) — mencatat kondisi pengembalian (`good` / `fair` / `damaged`) dan mengembalikan seluruh stok.
3. Anggota juga dapat membatalkan pengajuan berstatus `pending` (`cancelled`), dan seluruh stok alat otomatis kembali.

## Login dengan Akun Google (OAuth)

Endpoint Google OAuth sudah siap menggunakan **Laravel Socialite** (`/api/auth/google/redirect` & `/api/auth/google/callback`). Untuk mengaktifkannya:

1. Buat OAuth 2.0 Client ID di Google Cloud Console dengan Authorized Redirect URI:
   ```text
   http://127.0.0.1:8000/api/auth/google/callback
   ```
2. Isi variabel berikut di `backend/.env`:
   ```env
   GOOGLE_CLIENT_ID=your-client-id.apps.googleusercontent.com
   GOOGLE_CLIENT_SECRET=your-client-secret
   GOOGLE_REDIRECT_URI=http://127.0.0.1:8000/api/auth/google/callback
   ```

## Pengaturan Logo & Favicon

Admin dapat mengganti nama situs, tagline, logo, dan favicon browser langsung dari menu **Admin Panel → Pengaturan Tampilan** (`/admin/pengaturan`).
