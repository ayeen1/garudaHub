# Garuda-Hub (versi Laravel)

Dikerjakan oleh: NARENDRA WISNU MAHAPUTRA (252410102083) - Pemrograman Berbasis Web
Refactor aplikasi lelang proyek IT **Garuda-Hub** dari PHP native satu file (`src/index.php`) menjadi aplikasi **Laravel** dengan pola **MVC** dan **Eloquent ORM**.

Klien memasang proyek, developer mengajukan penawaran (bid), lalu klien memilih satu pemenang dan memberi rating ke developer pemenang. Admin mengelola user dan proyek.

**Website live:** https://garudahub-production-f2921853.up.railway.app (deploy dari branch `main` ke Railway, lihat [Tugas 3](#tugas-3-operation-go-live)).

## Fitur

| Kode | Fitur | Route utama |
|---|---|---|
| F1 | Daftar, masuk, keluar (peran klien / developer / admin) | `/register`, `/login`, `POST /logout` |
| F2 | Daftar proyek + pencarian | `/` |
| F3 | Detail proyek + daftar penawaran | `/projects/{project}` |
| F4 | Klien memasang proyek | `/projects/create` |
| F5 | Developer mengajukan penawaran, klien memilih pemenang | `POST /projects/{project}/bids`, `POST /projects/{project}/bids/{bid}/pick` |
| F6 | Dasbor: "Proyek Saya" (klien) dan "Penawaran Saya" (developer) | `/dashboard` |
| F7 | Panel admin: ubah peran, hapus user, hapus proyek | `/admin` |
| F8 | Klien mengubah dan menghapus proyeknya sendiri | `/projects/{project}/edit`, `PUT` dan `DELETE /projects/{project}` |
| F9 | Rating Developer: klien memberi 1 sampai 5 bintang + ulasan ke developer pemenang, rata-rata tampil di tabel penawaran | `POST /projects/{project}/rating` |

## Cara menjalankan (Laragon / Windows)

1. Clone repo (branch `main`):
   ```
   git clone https://github.com/ayeen1/garudaHub.git
   cd garudaHub
   cd garuda-laravel
   ```
2. Install dependency dan siapkan `.env`:
   ```
   composer install
   copy .env.example .env
   php artisan key:generate
   ```
3. Buat database kosong `garuda_laravel` di MySQL (lewat HeidiSQL / phpMyAdmin), lalu ubah bagian database di `.env`:
   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=garuda_laravel
   DB_USERNAME=root
   DB_PASSWORD=
   ```
4. Buat tabel dan isi data contoh:
   ```
   php artisan migrate --seed
   ```
5. Jalankan server, lalu buka http://127.0.0.1:8000
   ```
   php artisan serve
   ```

Untuk mengembalikan data ke kondisi awal: `php artisan migrate:fresh --seed`.

## Akun demo

| Peran | Email | Password |
|---|---|---|
| Admin | admin@example.com | admin123 |
| Klien | budi@example.com, siti@example.com, agus@example.com | klien123 |
| Developer | dewi@example.com, eko@example.com, fitri@example.com, gilang@example.com | dev123 |

> Hanya data dummy untuk pembelajaran. Website live memakai data contoh yang sama supaya bisa langsung dicoba.

## Struktur MVC

| Lapisan | File |
|---|---|
| Model | `app/Models/User.php`, `Category.php`, `Project.php`, `Bid.php`, `Rating.php` |
| Controller | `app/Http/Controllers/AuthController.php`, `ProjectController.php`, `BidController.php`, `RatingController.php`, `DashboardController.php`, `AdminController.php` |
| Validasi | `app/Http/Requests/StoreProjectRequest.php`, `StoreBidRequest.php`, `StoreRatingRequest.php` |
| Middleware | `app/Http/Middleware/EnsureRole.php` (alias `role`, didaftarkan di `bootstrap/app.php`) |
| View | `resources/views/layouts/app.blade.php`, `projects/*`, `auth/*`, `dashboard.blade.php`, `admin/index.blade.php` |
| Route | `routes/web.php` |
| Database | `database/migrations/*`, `database/seeders/*` |
| Aset | `public/css/app.css`, `public/js/app.js` |

## Skema database

```mermaid
erDiagram
    USERS ||--o{ PROJECTS : "memasang (client_id)"
    USERS ||--o{ BIDS : "mengajukan (developer_id)"
    CATEGORIES ||--o{ PROJECTS : "mengelompokkan"
    PROJECTS ||--o{ BIDS : "menerima"
    PROJECTS |o--o| BIDS : "pemenang (winning_bid_id)"
    PROJECTS ||--o| RATINGS : "dinilai"
    USERS ||--o{ RATINGS : "menerima (developer_id)"
```

- Pemenang disimpan di `projects.winning_bid_id`, bukan flag `bids.is_winner`, jadi satu proyek pasti punya paling banyak satu pemenang.
- `bids` punya `UNIQUE(project_id, developer_id)`: satu developer hanya bisa menawar sekali per proyek.
- Status proyek: `open` (terbuka), `closed` (ditutup), `awarded` (ada pemenang).
- `ratings` punya `UNIQUE(project_id)`: satu proyek hanya bisa dirating sekali, oleh kliennya, untuk developer pemenangnya.

## Perubahan utama dari versi lama

| Versi lama (`src/index.php`) | Versi Laravel |
|---|---|
| Semua logika, query, dan HTML di satu file | Dipisah ke Model, View, Controller |
| Query SQL manual (PDO) | Eloquent ORM + relasi (`hasMany`, `belongsTo`) dan eager loading (`with`, `withCount`) untuk menghindari N+1 |
| Routing lewat `?page=...` | Route bernama di `routes/web.php` + route model binding |
| Validasi manual di tiap halaman | Form Request (`StoreProjectRequest`, `StoreBidRequest`) dengan pesan bahasa Indonesia |
| Cek peran manual di tiap halaman | Middleware `EnsureRole` (`role:client`, `role:developer`, `role:admin`) |
| Token CSRF buatan sendiri | `@csrf` bawaan Laravel di setiap form |
| Kategori berupa teks bebas | Tabel `categories` dengan foreign key |
| JS inline `onsubmit="confirm()"` | Atribut `data-confirm` + `public/js/app.js` (siap untuk CSP) |

Pengamanan lain yang sudah ada:
- Password di-hash bcrypt (cast `hashed` di model `User`), sesi diregenerasi saat login dan diinvalidasi saat logout.
- Klien hanya bisa memilih pemenang di proyeknya sendiri (cek pemilik, 403 kalau bukan), memakai `DB::transaction` + `lockForUpdate()` supaya tidak ada dua pemenang.
- Admin tidak bisa mengubah peran atau menghapus akunnya sendiri.
- Semua output Blade memakai `{{ }}` (otomatis di-escape, mencegah XSS).

## Tugas 2: Keamanan dan Scan OWASP ZAP

Hasil Automated Scan OWASP ZAP 2.17.1 ke `http://127.0.0.1:8000`: **0 High, 0 Medium**, 3 Low, 2 Informational. Komentar NIM terlihat di `resources/views/projects/show.blade.php` baris 27 (jendela kiri).

![Hasil scan OWASP ZAP berdampingan dengan komentar NIM di kode](docs/tugas2-zap-scan.png)

| Ancaman | Pengaman | Lokasi |
|---|---|---|
| SQL Injection | Query builder dan Eloquent dengan parameter binding, tanpa query mentah | `ProjectController.php` baris 20, `AuthController.php` baris 25 |
| Stored XSS | Output Blade `{{ }}` (escape HTML) dan header Content-Security-Policy | `show.blade.php` baris 27, `app/Http/Middleware/SecurityHeaders.php` |
| Password bocor | Hash bcrypt (cast `hashed`), password minimal 8 karakter berisi huruf dan angka | `app/Models/User.php`, `AuthController.php` (register) |
| Session fixation | `session()->regenerate()` saat login; logout lewat POST dengan `invalidate()` dan `regenerateToken()` | `AuthController.php` |
| CSRF | `@csrf` di semua form; request dari situs lain ditolak 419 | semua form Blade |
| Brute force | Rate limit `throttle:5,1` di login dan register (429 Too Many Requests) | `routes/web.php` |
| Clickjacking, MIME sniffing | `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy` di semua respons | `SecurityHeaders.php`, didaftarkan di `bootstrap/app.php` |

Alert Low yang tersisa:
- **Big Redirect Detected**: respons redirect Laravel hanya berisi teks "Redirecting to ...", tanpa data sensitif.
- **Cookie No HttpOnly Flag**: cookie `XSRF-TOKEN` memang dibuat bisa dibaca JavaScript. Cookie sesi tetap HttpOnly.
- **X-Content-Type-Options Header Missing**: muncul di file statis yang dilayani langsung oleh `php artisan serve` tanpa lewat middleware. Semua halaman Laravel sudah mengirim header ini.

## Tugas 3: Operation Go-Live

**URL live:** https://garudahub-production-f2921853.up.railway.app

### Alur Git

1. Branch `operation-go-live` dibuat dari `refactor/laravel` (hasil tugas 1 dan 2).
2. Fitur dikerjakan di branch itu dalam commit kecil: data rating, form rating + CRUD proyek, test, persiapan deploy.
3. Branch digabung ke `main` dengan `git merge --no-ff` supaya commit merge terlihat di riwayat (`226aaf6`, lalu `415558b` untuk perbaikan deploy).
4. Railway men-deploy dari branch `main`.

### Fitur baru

- **Rating Developer** (`RatingController`, `StoreRatingRequest`, tabel `ratings`): hanya klien pemilik proyek yang sudah ada pemenangnya yang bisa memberi rating, sekali per proyek. `developer_id` diambil dari pemenang di database, bukan dari input form, jadi rating tidak bisa diarahkan ke developer lain. Skor divalidasi `between:1,5` dan ulasan ditampilkan dengan `{{ }}` (aman XSS).
- **Ubah dan hapus proyek** (melengkapi catatan tugas 1): hanya pemilik (selain itu 403). Proyek yang sudah ada pemenangnya tidak bisa diubah. Form dipakai bersama lewat `projects/_form.blade.php`.

### Pengujian

`php artisan test`: 15 test lulus, termasuk `tests/Feature/RatingTest.php` (7 test) dan `tests/Feature/ProjectCrudTest.php` (6 test): kasus berhasil, input tidak valid, akses orang lain ditolak 403, dan ulasan berisi tag script tampil sebagai teks.

### Konfigurasi deploy (Railway)

| Pengaturan | Nilai |
|---|---|
| Sumber | GitHub `ayeen1/garudaHub`, branch `main`, Root Directory `/garuda-laravel` |
| Builder | Railpack (FrankenPHP, PHP 8.4 dari `composer.json`) |
| Database | Service MySQL Railway, disambungkan lewat `DB_URL=${{MySQL.MYSQL_URL}}` |
| Pre-deploy | `php artisan migrate --force --seed` (seeder otomatis dilewati kalau data sudah ada) |
| Variabel penting | `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` baru khusus server, `SESSION_SECURE_COOKIE=true`, `LOG_CHANNEL=stderr` |
| HTTPS | Domain `*.up.railway.app`; `trustProxies` di `bootstrap/app.php` supaya Laravel tahu request aslinya HTTPS |

Rahasia (`APP_KEY`, password database) hanya disimpan di variabel Railway, tidak pernah masuk repo. Template variabel ada di `.env.example`.

