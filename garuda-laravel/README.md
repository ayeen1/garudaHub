# Garuda-Hub (versi Laravel)

Dikerjakan oleh: NARENDRA WISNU MAHAPUTRA (252410102083) - Pemrograman Berbasis Web
Refactor aplikasi lelang proyek IT **Garuda-Hub** dari PHP native satu file (`src/index.php`) menjadi aplikasi **Laravel** dengan pola **MVC** dan **Eloquent ORM**.

Klien memasang proyek, developer mengajukan penawaran (bid), lalu klien memilih satu pemenang. Admin mengelola user dan proyek.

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

## Cara menjalankan (Laragon / Windows)

1. Clone repo dan pindah ke branch `refactor/laravel`:
   ```
   git clone https://github.com/ayeen1/garudaHub.git
   cd garudaHub
   git checkout refactor/laravel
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

> Hanya data dummy untuk pembelajaran. Jangan dipakai di server publik.

## Struktur MVC

| Lapisan | File |
|---|---|
| Model | `app/Models/User.php`, `Category.php`, `Project.php`, `Bid.php` |
| Controller | `app/Http/Controllers/AuthController.php`, `ProjectController.php`, `BidController.php`, `DashboardController.php`, `AdminController.php` |
| Validasi | `app/Http/Requests/StoreProjectRequest.php`, `StoreBidRequest.php` |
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
```

- Pemenang disimpan di `projects.winning_bid_id`, bukan flag `bids.is_winner`, jadi satu proyek pasti punya paling banyak satu pemenang.
- `bids` punya `UNIQUE(project_id, developer_id)`: satu developer hanya bisa menawar sekali per proyek.
- Status proyek: `open` (terbuka), `closed` (ditutup), `awarded` (ada pemenang).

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
