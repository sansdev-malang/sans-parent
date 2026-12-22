# SAANS Parent Portal (`sans-parent`)

Portal Resmi Wali Murid terintegrasi untuk **Yayasan Pendidikan Anak Saleh Malang**, yang menghubungkan orang tua/wali murid dengan data akademik, tumbuh kembang, presensi, penjemputan, keuangan, pengumuman, dan e-Rapor dari unit **PAUD**, **SD**, dan **SMP** dalam satu aplikasi.

![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![Vue.js](https://img.shields.io/badge/Vue.js-3.5-4FC08D?style=flat-square&logo=vuedotjs&logoColor=white)
![Inertia.js](https://img.shields.io/badge/Inertia.js-3.0-9553E9?style=flat-square&logo=inertia&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4.1-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-%5E8.3-777BB4?style=flat-square&logo=php&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-green?style=flat-square)

---

## Fitur Utama

### Portal Wali Murid

- **Multi-Child Switcher & Penautan Anak** (`/switch-student/{student}`, `/link-child`)
  Satu akun wali murid dapat menautkan dan berpindah antar profil anak di berbagai jenjang (PAUD, SD, maupun SMP).
- **Dashboard Terpadu** (`/dashboard`)
  Menampilkan ringkasan presensi, status penjemputan digital _live_, status surat izin, jurnal pembelajaran terbaru, kontak WhatsApp wali kelas riil, serta ringkasan status e-Rapor per Tahun Ajaran (TA).
- **Presensi & Surat Izin Digital** (`/attendance`, `/permits`)
  Pantau rekam kehadiran harian siswa dan ajukan/pantau status surat izin sakit atau izin berhalangan secara daring.
- **Penjemputan Digital (Digital Pickup)** (`/pickup`)
  Pemantauan status antrean dan proses penjemputan siswa secara waktu nyata dari portal.
- **Jurnal Pembelajaran & Feedback Mingguan PAUD** (`/academics/journal`, `/academics/journal/feedback`)
  Catatan kegiatan belajar kelas (termasuk dukungan multi-rombel PAUD: Reguler/TK/KB, Daycare, TPQ) serta fitur **Feedback Mingguan 2-Arah** antara guru dan wali murid khusus jenjang PAUD.
- **Tumbuh Kembang DDTK (PAUD)** (`/growth/ddtk`)
  Rekam pemantauan Deteksi Dini Tumbuh Kembang anak usia dini.
- **Nilai CBT (SD & SMP)** (`/academics/cbt`)
  Transparansi hasil ujian berbasis komputer untuk jenjang SD dan SMP.
- **e-Rapor Digital** (`/reports`)
  Akses dan konfirmasi penerimaan rapor terintegrasi dari basis data `sans-rapor` (Rapor Reguler, Daycare/TPA, dan TPQ untuk PAUD; Rapor Mengaji/Keislaman untuk SD & SMP).
- **Buku Induk Siswa 2-Arah** (`/student/dossier`)
  Pembaruan biodata siswa oleh wali murid yang tersinkronisasi dua arah ke unit sekolah terkait.
- **Keuangan & Kantin Sehat** (`/finance`, `/canteen`)
  Informasi tagihan/pembayaran pendidikan serta pemantauan transaksi kantin sehat siswa.
- **Pengumuman Unit & Rombel** (`/announcements`)
  Pengumuman khusus wali murid per unit sekolah dan/atau per kelas lengkap dengan unduhan lampiran.
- **Pengaturan Akun, Keamanan & PWA** (`/settings/profile`, `/settings/security`, `/settings/appearance`)
  Pengelolaan profil & nomor WhatsApp wali murid, daftar anak tertaut, keamanan akun (Two-Factor Authentication & Passkeys via Laravel Fortify / `@laravel/passkeys`), pengaturan tema tampilan, serta dukungan **Progressive Web App (PWA)** (`public/manifest.json`, `public/sw.js`).

### Panel Admin & Super Admin (`/admin/*`)

- **Dashboard Admin** (`/admin/dashboard`)
- **Manajemen Unit Sekolah & Koneksi Database Lintas Unit** (`/admin/school-units`, `/admin/database-connections`)
- **Manajemen Pengguna & Sinkronisasi Akun Wali Murid** (`/admin/users`)
- **Monitoring Siswa & Pratinjau Tampilan Wali Murid** (`/admin/students`)
- **Manajemen Pengumuman Portal, Pengaturan Portal & Pengaturan Sistem** (`/admin/announcements`, `/admin/settings`, `/admin/system-settings`)

---

## Arsitektur Integrasi Multi-Unit

`sans-parent` memiliki basis data portalnya sendiri untuk akun wali murid, tautan siswa, pengaturan portal, dan log aktivitas, serta membaca/menulis data operasional langsung ke basis data unit sekolah melalui koneksi MySQL terpisah yang dikonfigurasi di `config/database.php` dan/atau menu **Database Connections** di Panel Admin (`UnitDatabaseConnection`):

```text
                        ┌─────────────────────────────┐
                        │        sans-parent          │
                        │   (DB Portal Wali Murid)    │
                        └──────────────┬──────────────┘
                                       │
        ┌──────────────────────────────┼──────────────────────────────┐
        ▼                              ▼                              ▼
┌───────────────┐              ┌───────────────┐              ┌───────────────┐
│  koneksi: paud│              │  koneksi: sd  │              │ koneksi: smp  │
│  (sans-paud)  │              │   (sans-sd)   │              │  (sans-smp)   │
└───────┬───────┘              └───────┬───────┘              └───────┬───────┘
        │                              │                              │
        └──────────────────────────────┼──────────────────────────────┘
                                       ▼
                        ┌─────────────────────────────┐
                        │         sans-rapor          │
                        │   (e-Rapor & Narasi PAUD)   │
                        └─────────────────────────────┘
```

---

## Tech Stack

### Backend

- **PHP**: `^8.3`
- **Laravel Framework**: `^13.17`
- **Inertia.js Laravel**: `^3.0`
- **Laravel Fortify**: `^1.37.2`
- **Laravel Wayfinder**: `^0.1.14`
- **Kualitas & Testing**: Pest (`^5.3`), Larastan (`^3.9`), Laravel Pint (`^1.27`)

### Frontend

- **Vue**: `^3.5.13` (`<script setup>` + TypeScript `^5.2.2`)
- **Inertia.js Vue 3**: `^3.0.0`
- **Tailwind CSS**: `^4.1.1`
- **UI & Utilitas**: `reka-ui` (`^2.9.8`), `@lucide/vue` (`^1.17.0`), `vue-sonner` (`^2.0.0`), `@laravel/passkeys` (`^0.2.0`), `@vueuse/core` (`^12.8.2`)
- **Bundler & Tooling**: `vite-plus` (`1.4.0`), `vue-tsc` (`^3.3.13`)

---

## Struktur Direktori Utama

```text
app/
├── Http/Controllers/
│   ├── Admin/                 # Manajemen unit, koneksi DB, user, monitoring siswa, pengaturan
│   ├── Settings/              # Profil wali murid, keamanan (2FA/Passkey), tampilan
│   └── ...                    # Dashboard, Presensi, Pickup, Jurnal, DDTK, CBT, e-Rapor, Dossier, dll.
├── Models/                    # Model portal (User, Student, SchoolUnit, UnitDatabaseConnection, dll.)
└── Services/
    └── ParentSyncService.php  # Sinkronisasi akun wali murid & penautan siswa lintas unit
config/
└── database.php               # Koneksi DB portal + koneksi paud, sd, smp
resources/js/
├── components/                # Komponen UI & PWA (PwaInstallPrompt, MobileBottomNav, dll.)
└── pages/                     # Halaman Inertia (Dashboard, Academics, Growth, Reports, Admin, settings)
routes/
├── web.php                    # Route portal wali murid & admin
└── settings.php               # Route pengaturan akun
```

---

## Instalasi & Konfigurasi Lokal

### 1. Prasyarat

- PHP `>= 8.3` beserta ekstensi standar Laravel (`pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`)
- Composer
- Node.js & npm
- MySQL / MariaDB (untuk database portal dan akses database unit `sans-paud`, `sans-sd`, `sans-smp`, `sans-rapor`)

### 2. Clone & Pasang Dependensi

```bash
git clone https://github.com/<username-atau-org>/sans-parent.git
cd sans-parent

composer install
npm install
```

### 3. Konfigurasi `.env`

Salin berkas `.env.example` menjadi `.env`:

```bash
cp .env.example .env
php artisan key:generate
```

Sesuaikan konfigurasi aplikasi, basis data utama portal, serta koneksi lintas unit pada `.env`:

```env
APP_NAME="SAANS Parent Portal"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://sans-parent.test

# Database Utama Portal (sans-parent)
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sans_parent
DB_USERNAME=root
DB_PASSWORD=

# Koneksi Database Unit PAUD
DB_PAUD_HOST=127.0.0.1
DB_PAUD_PORT=3306
DB_PAUD_DATABASE=sans-paud
DB_PAUD_USERNAME=root
DB_PAUD_PASSWORD=

# Koneksi Database Unit SD
DB_SD_HOST=127.0.0.1
DB_SD_PORT=3306
DB_SD_DATABASE=sans-sd
DB_SD_USERNAME=root
DB_SD_PASSWORD=

# Koneksi Database Unit SMP
DB_SMP_HOST=127.0.0.1
DB_SMP_PORT=3306
DB_SMP_DATABASE=sans-smp
DB_SMP_USERNAME=root
DB_SMP_PASSWORD=

# URL Aplikasi Unit PAUD (untuk aset/media terkait)
PAUD_URL=http://sans-paud.test
```

> [!NOTE]
> Jika host/port/user/password unit sama dengan database utama, variabel `DB_*_HOST`, `DB_*_PORT`, `DB_*_USERNAME`, dan `DB_*_PASSWORD` otomatis fallback ke `DB_HOST`, `DB_PORT`, `DB_USERNAME`, dan `DB_PASSWORD` sesuai definisi di [`config/database.php`](config/database.php). Konfigurasi koneksi unit juga dapat dikelola secara dinamis melalui Panel Admin (`/admin/database-connections`).

### 4. Migrasi & Storage Link

```bash
php artisan migrate
php artisan storage:link
```

---

## Perintah Pengembangan & Pengujian

### Menjalankan Server Pengembangan

```bash
# Menjalankan stack dev Laravel (via composer script)
composer dev

# Atau menjalankan Vite frontend dev server secara terpisah
npm run dev
```

### Build Aset Produksi

```bash
npm run build
```

### Pemeriksaan Kode, Tipe & Tes

```bash
# Pemeriksaan frontend (vp check & TypeScript)
npm run check
npm run types:check

# Formatting PHP dengan Laravel Pint
composer lint
composer lint:check

# Analisis statis PHP dengan Larastan
composer types:check

# Menjalankan seluruh rangkaian cek & unit/feature test (Pest)
composer test
composer ci:check
```

---

## Panduan Singkat Deploy Produksi

```bash
git pull origin main
composer install --no-dev --optimize-autoloader
npm install
npm run build

php artisan migrate --force
php artisan storage:link
php artisan optimize
```

> [!TIP]
> Pastikan direktori `storage/` dan `bootstrap/cache/` memiliki izin tulis untuk user web server, serta pastikan kredensial MySQL yang digunakan memiliki hak akses ke database `sans_parent`, `sans-paud`, `sans-sd`, `sans-smp`, dan `sans-rapor` sesuai kebutuhan unit yang aktif.

---

## Lisensi

Proyek ini menggunakan lisensi [MIT](https://opensource.org/licenses/MIT).
