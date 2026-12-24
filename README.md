# CRM Medical Device

**Customer Relationship Management System** untuk mendukung pengelolaan proses bisnis PT Radja Usada Mandiri, mulai dari hubungan pelanggan dan aktivitas penjualan hingga produk, persediaan, dan operasional.

<p align="center">
  <strong>Laravel 12 · PHP 8.2+ · PostgreSQL 18 · Blade · Vite</strong>
</p>

<p align="center">
  <a href="https://github.com/UseMoc13/crm-medical-device">Repository</a>
  ·
  <a href="docs/INSTALLATION_GUIDE.md">Installation Guide</a>
</p>

---

## Daftar Isi

- [Tentang Proyek](#tentang-proyek)
- [Modul Aplikasi](#modul-aplikasi)
- [Teknologi](#teknologi)
- [Persyaratan Sistem](#persyaratan-sistem)
- [Instalasi Lokal](#instalasi-lokal)
- [Menjalankan Aplikasi](#menjalankan-aplikasi)
- [Deployment Online](#deployment-online)
- [Database dan Akun Pengguna](#database-dan-akun-pengguna)
- [Troubleshooting](#troubleshooting)
- [Dokumentasi](#dokumentasi)
- [Keamanan](#keamanan)

## Tentang Proyek

CRM Medical Device merupakan aplikasi berbasis web yang dikembangkan untuk membantu pengelolaan data dan aktivitas bisnis perusahaan perangkat medis secara terintegrasi. Aplikasi menggunakan Laravel sebagai backend, Blade untuk antarmuka, dan PostgreSQL sebagai basis data.

Sistem menyediakan pengelolaan data pelanggan, aktivitas, proses penjualan, katalog produk, serta persediaan dalam satu aplikasi. Hak akses pengguna dikelola melalui role dan permission.

## Modul Aplikasi

Modul yang tersedia pada aplikasi meliputi:

| Area | Modul |
|---|---|
| Overview | Dashboard |
| General & Workspace | Activities, Calendar, To-Do, Notifications, Announcements |
| Customer & Lead | Customers, Contacts, Leads |
| Sales CRM | Opportunities, Quotations, Sales Orders, Contracts |
| Product & Inventory | Products, Categories, Inventory, Stock Movements |

Ketersediaan menu dan tindakan dapat berbeda sesuai role serta permission pengguna.

## Teknologi

| Komponen | Teknologi |
|---|---|
| Backend | PHP, Laravel 12 |
| Frontend | Laravel Blade, JavaScript, CSS |
| Asset bundling | Vite, Node.js, npm |
| Database | PostgreSQL (target versi 18) |
| Dependency management | Composer, npm |
| Version control | Git, GitHub |

## Persyaratan Sistem

Siapkan perangkat berikut sebelum instalasi:

- PHP **8.2 atau lebih baru** yang kompatibel dengan Laravel 12.
- Composer.
- Node.js dan npm.
- PostgreSQL (proyek ditujukan untuk PostgreSQL 18).
- Git.
- Ekstensi PHP PostgreSQL seperti `pdo_pgsql` dan `pgsql`, serta ekstensi Laravel yang diperlukan.

Periksa instalasi:

```bash
php -v
composer -V
node -v
npm -v
git --version
```

## Instalasi Lokal

Panduan berikut menggunakan Windows PowerShell. Untuk sistem operasi lain, sesuaikan perintah terminalnya.

### 1. Clone repository

```powershell
git clone https://github.com/UseMoc13/crm-medical-device.git
cd crm-medical-device
git switch main
```

### 2. Siapkan database PostgreSQL

Buat database kosong, misalnya:

```sql
CREATE DATABASE crm_medical_device;
```

Siapkan host, port, nama database, username, dan password PostgreSQL.

### 3. Konfigurasi environment

Salin file contoh:

```powershell
Copy-Item .env.example .env
```

Atur nilai berikut pada file `.env` sesuai konfigurasi lokal:

```dotenv
APP_NAME="CRM Medical Device"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=crm_medical_device
DB_USERNAME=postgres
DB_PASSWORD=PASSWORD_POSTGRESQL_ANDA
```

Ganti `PASSWORD_POSTGRESQL_ANDA` dengan password PostgreSQL milik Anda.

### 4. Install dependency dan siapkan aplikasi

```powershell
composer install
npm install
php artisan key:generate
npm run build
```

### 5. Jalankan migration dan seeder

Pastikan database sudah benar dan dapat diakses sebelum menjalankan:

```powershell
php artisan migrate
php artisan db:seed
```

Seeder utama mengisi katalog permission. Seeder tersebut tidak otomatis membuat akun administrator atau akun pengguna.

> **Penting:** Jangan menjalankan `php artisan migrate:fresh` pada database yang berisi data penting karena perintah tersebut menghapus seluruh tabel sebelum membuat ulang skema.

## Menjalankan Aplikasi

Jalankan server Laravel:

```powershell
php artisan serve
```

Buka aplikasi melalui:

[`http://127.0.0.1:8000`](http://127.0.0.1:8000)

Untuk pengembangan frontend dengan Vite, jalankan pada terminal kedua:

```powershell
npm run dev
```

## Deployment Online

Repository GitHub berfungsi sebagai tempat penyimpanan source code dan pengelolaan versi. Agar aplikasi dapat diakses secara online, source code perlu dijalankan pada layanan hosting yang mendukung Laravel/PHP dan PostgreSQL.

Salah satu opsi deployment yang dapat digunakan adalah **Railway**:

1. Buat project pada Railway.
2. Tambahkan layanan PostgreSQL.
3. Hubungkan repository GitHub ini sebagai layanan aplikasi.
4. Pilih branch `main` sebagai source deployment.
5. Atur environment variables aplikasi menggunakan kredensial database dari Railway.
6. Konfigurasikan proses build dan web server Laravel.
7. Jalankan migration production setelah koneksi database dan backup dipastikan siap.
8. Atur domain dan HTTPS, lalu uji aplikasi.

Variabel production minimal:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_KEY=BASE64_KEY_YANG_AMAN
APP_URL=https://DOMAIN-APLIKASI

DB_CONNECTION=pgsql
DB_HOST=HOST_DATABASE
DB_PORT=5432
DB_DATABASE=NAMA_DATABASE
DB_USERNAME=USERNAME_DATABASE
DB_PASSWORD=PASSWORD_DATABASE
```

Build dependency dan asset production:

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

Jalankan migration production:

```bash
php artisan migrate --force
```

**Catatan deployment:** GitHub Pages tidak dapat menjalankan backend Laravel maupun PostgreSQL. Repository saat ini belum menyertakan konfigurasi Railway khusus seperti `Dockerfile`, `railway.json`, atau `nixpacks.toml`. Karena itu, konfigurasi build/start dan web server harus disiapkan serta diuji pada layanan hosting yang dipilih. Document root web harus mengarah ke direktori `public`.

Langkah lebih lengkap tersedia di [Installation Guide](docs/INSTALLATION_GUIDE.md).

## Database dan Akun Pengguna

- Gunakan PostgreSQL sebagai database aplikasi.
- Jalankan migration sebelum menggunakan aplikasi.
- Seeder katalog permission tidak membuat akun Super Admin maupun akun demo.
- Siapkan akun awal melalui mekanisme provisioning/admin yang aman dan tersedia untuk deployment proyek.
- Berikan role dan permission sesuai tanggung jawab pengguna.

Jangan mengasumsikan adanya username atau password default apabila belum ditetapkan oleh administrator proyek.

## Troubleshooting

| Kendala | Pemeriksaan |
|---|---|
| Database connection refused | Pastikan PostgreSQL aktif dan konfigurasi koneksi pada `.env` benar. |
| PDO PostgreSQL driver tidak ditemukan | Aktifkan ekstensi PHP `pdo_pgsql` dan `pgsql`. |
| APP_KEY missing | Jalankan `php artisan key:generate` untuk instalasi lokal. |
| Migration gagal | Periksa log, koneksi PostgreSQL, hak akses database, dan urutan migration. |
| HTTP 500 | Periksa `storage/logs/laravel.log` dan log hosting. |
| Asset CSS/JS tidak tampil | Jalankan `npm install` dan `npm run build`, lalu periksa hasil build pada `public/build`. |

Untuk melihat log Laravel pada Windows PowerShell:

```powershell
Get-Content .\storage\logs\laravel.log -Tail 100
```

## Dokumentasi

- **[Panduan Instalasi dan Deployment](docs/INSTALLATION_GUIDE.md)** — langkah instalasi lokal, konfigurasi database, deployment online, dan troubleshooting.
- [Laravel 12 Documentation](https://laravel.com/docs/12.x)
- [Laravel Deployment](https://laravel.com/docs/12.x/deployment)
- [PostgreSQL Documentation](https://www.postgresql.org/docs/)
- [Railway Documentation](https://docs.railway.com/)

## Keamanan

- Jangan commit file `.env`, password, token, atau secret ke repository.
- Gunakan `APP_DEBUG=false` pada production.
- Gunakan HTTPS untuk akses aplikasi online.
- Batasi akses database dan gunakan kredensial dengan hak minimum.
- Lakukan backup database secara berkala dan uji proses pemulihannya.
- Jangan menjalankan perintah yang menghapus database pada environment production.
- Gunakan storage persisten untuk file upload yang perlu dipertahankan setelah deployment.

---

<p align="center">
  <strong>CRM Medical Device</strong><br>
  PT Radja Usada Mandiri
</p>
