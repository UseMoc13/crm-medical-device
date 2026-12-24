# CRM Medical Device — Installation & Deployment Guide

Panduan ini menjelaskan cara menjalankan CRM Medical Device secara lokal di Windows maupun menyiapkannya untuk deployment online menggunakan GitHub dan Railway.

> **Catatan versi:** Panduan ini ditulis berdasarkan source code branch `main` yang diperiksa pada 24 Desember 2026. Repository menggunakan Laravel 12, PHP ^8.2, dan PostgreSQL. Periksa kembali konfigurasi branch sebelum instalasi karena kebutuhan teknis dapat berubah.

## 1. Gambaran arsitektur

Aplikasi terdiri dari:
- Backend: Laravel 12 (PHP).
- Frontend: Laravel Blade, CSS/JavaScript, dan Vite.
- Database: PostgreSQL.
- Dependency backend: Composer.
- Dependency frontend: Node.js dan npm.
- Repository: GitHub.

GitHub berfungsi sebagai tempat penyimpanan source code dan kolaborasi. GitHub Pages bukan hosting untuk menjalankan aplikasi Laravel karena tidak menjalankan PHP maupun database PostgreSQL. Untuk penggunaan online, gunakan layanan hosting aplikasi seperti Railway atau server PHP yang kompatibel.

## 2. Persiapan instalasi lokal (Windows)

Siapkan perangkat lunak berikut:
- Git.
- PHP 8.2 atau versi yang kompatibel dengan Laravel 12.
- Composer.
- Node.js dan npm.
- PostgreSQL (proyek dikonfigurasi untuk PostgreSQL 18).
- Database client seperti DBeaver (opsional, untuk mengelola database).

Pastikan PHP mengaktifkan ekstensi yang dibutuhkan Laravel dan PostgreSQL, termasuk `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `fileinfo`, `tokenizer`, `xml`, `ctype`, dan `curl`.

Periksa instalasi melalui PowerShell:

```powershell
php -v
composer -V
node -v
npm -v
git --version
```

Periksa ekstensi PostgreSQL:

```powershell
php -m | Select-String "pdo_pgsql|pgsql|mbstring|openssl"
```

## 3. Mengunduh source code

Buka PowerShell, lalu jalankan:

```powershell
git clone https://github.com/UseMoc13/crm-medical-device.git
cd crm-medical-device
git switch main
```

Untuk memperbarui source code yang sudah pernah diunduh:

```powershell
git switch main
git pull origin main
```

## 4. Membuat database PostgreSQL

Jalankan PostgreSQL, kemudian buat database kosong bernama `crm_medical_device`.

Contoh melalui SQL:

```sql
CREATE DATABASE crm_medical_device;
```

Catat host, port, nama database, username, dan password PostgreSQL. Nilai tersebut akan dimasukkan ke file environment aplikasi.

## 5. Mengatur environment aplikasi

Buat file `.env` berdasarkan template:

```powershell
Copy-Item .env.example .env
```

Buka file `.env`, kemudian sesuaikan konfigurasi berikut:

```dotenv
APP_NAME="CRM Medical Device"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=crm_medical_device
DB_USERNAME=postgres
DB_PASSWORD=PASSWORD_POSTGRESQL_ANDA
DB_SSLMODE=prefer

SESSION_DRIVER=database
QUEUE_CONNECTION=database
CACHE_STORE=database
```

Ganti `PASSWORD_POSTGRESQL_ANDA` dengan password PostgreSQL lokal. Jangan mengunggah file `.env` ke GitHub karena berisi kredensial dan konfigurasi rahasia.

## 6. Instalasi dependency

Jalankan perintah berikut dari direktori utama proyek:

```powershell
composer install
npm install
```

Buat application key:

```powershell
php artisan key:generate
```

Bangun asset frontend:

```powershell
npm run build
```

## 7. Menyiapkan struktur database

Pastikan konfigurasi database pada `.env` sudah benar dan database dapat diakses.

Jalankan migration:

```powershell
php artisan migrate
```

Jalankan seeder katalog permission:

```powershell
php artisan db:seed
```

Seeder utama saat ini memanggil `CrmPermissionCatalogSeeder`, yang mengisi katalog permission dan memerlukan PostgreSQL. Seeder tersebut **tidak membuat akun administrator, role pengguna, atau assignment akun**.

Jangan menjalankan `php artisan migrate:fresh` pada database yang berisi data penting karena perintah tersebut menghapus tabel dan data sebelum membuat ulang struktur.

Untuk mengetahui status migration:

```powershell
php artisan migrate:status
```

## 8. Menjalankan aplikasi lokal

Jalankan server Laravel:

```powershell
php artisan serve
```

Buka browser pada:

```text
http://127.0.0.1:8000
```

Untuk menjalankan Vite dalam mode pengembangan, buka terminal kedua:

```powershell
npm run dev
```

Alternatif: script Composer `composer run dev` menjalankan Laravel server, queue listener, log viewer Pail, dan Vite secara bersamaan. Gunakan terminal yang mendukung seluruh proses tersebut.

## 9. Akun pengguna dan hak akses

Setelah instalasi database, siapkan akun pengguna melalui mekanisme administrasi/provisioning yang tersedia pada source code atau prosedur deployment proyek.

Penting:
- Seeder default tidak membuat akun Super Admin.
- Jangan mengasumsikan username dan password default jika belum disediakan secara resmi.
- Gunakan mekanisme provisioning yang aman dan password yang kuat.
- Atur role serta permission sesuai tanggung jawab pengguna.
- Jangan membagikan password atau APP_KEY melalui repository.

Jika belum tersedia akun administrator pada instalasi baru, periksa prosedur provisioning yang disediakan proyek sebelum digunakan oleh pengguna akhir.

## 10. Deployment online melalui GitHub dan Railway

### 10.1 Peran setiap layanan

- GitHub: menyimpan source code dan branch `main`.
- Railway: menjalankan aplikasi Laravel.
- Railway PostgreSQL: menyimpan data aplikasi.
- Domain: alamat publik aplikasi (dapat menggunakan domain yang disediakan Railway atau domain sendiri).

GitHub saja tidak menjalankan aplikasi Laravel. Hubungkan repository GitHub ke layanan hosting aplikasi.

### 10.2 Buat project dan database

1. Login ke Railway.
2. Buat project baru.
3. Tambahkan layanan PostgreSQL.
4. Tambahkan layanan aplikasi dari repository GitHub `UseMoc13/crm-medical-device`.
5. Pilih branch `main` sebagai source deployment.
6. Pastikan Railway memiliki akses ke repository tersebut.

Nama menu dan tampilan Railway dapat berubah mengikuti versi layanan.

### 10.3 Konfigurasi environment variables

Atur environment variables pada service aplikasi Railway. Gunakan kredensial PostgreSQL dari service database Railway, bukan kredensial database lokal.

Konfigurasi minimal:

```dotenv
APP_NAME="CRM Medical Device"
APP_ENV=production
APP_DEBUG=false
APP_KEY=BASE64_KEY_YANG_DIBUAT_SECARA_AMAN
APP_URL=https://DOMAIN-APLIKASI-ANDA

DB_CONNECTION=pgsql
DB_HOST=HOST_POSTGRESQL_RAILWAY
DB_PORT=5432
DB_DATABASE=NAMA_DATABASE_RAILWAY
DB_USERNAME=USERNAME_DATABASE_RAILWAY
DB_PASSWORD=PASSWORD_DATABASE_RAILWAY
DB_SSLMODE=require

SESSION_DRIVER=database
QUEUE_CONNECTION=database
CACHE_STORE=database
```

Gunakan nilai koneksi yang diberikan Railway. Jika Railway menyediakan connection URL, ikuti format dan ketentuan variabel database yang didukung konfigurasi aplikasi.

Jaga `APP_KEY` agar tetap sama pada deployment berikutnya. Jangan menggantinya secara sembarangan karena dapat membuat data sesi atau data terenkripsi yang sudah ada tidak dapat dibaca.

### 10.4 Build dan start aplikasi

Repository memiliki script frontend `npm run build` dan dependency Composer untuk Laravel. Pastikan proses build deployment:
1. Menginstal dependency Composer.
2. Menginstal dependency npm.
3. Menjalankan `npm run build`.
4. Menjalankan aplikasi menggunakan web server yang sesuai untuk Laravel.
5. Mengarahkan document root web ke direktori `public`, bukan root repository.

Repository yang diperiksa tidak memiliki file `Procfile`, `Dockerfile`, `railway.json`, `railway.toml`, atau `nixpacks.toml` pada root. Karena itu, jangan menganggap konfigurasi build/start Railway sudah disediakan. Tentukan dan uji konfigurasi deployment PHP/Laravel yang sesuai pada Railway sebelum mengandalkan deployment otomatis.

Perintah build yang relevan:

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

Start command harus menjalankan web server produksi yang kompatibel dengan Laravel dan menggunakan direktori `public` sebagai document root. Jangan mengandalkan `php artisan serve` sebagai konfigurasi web server produksi tanpa menilai kebutuhan dan panduan platform.

### 10.5 Migration pada production

Setelah koneksi database production benar dan backup tersedia, jalankan migration sebagai release/deploy step:

```bash
php artisan migrate --force
```

Jalankan seeder hanya bila memang dibutuhkan dan sudah dinilai aman:

```bash
php artisan db:seed --force
```

Seeder default hanya mengisi katalog permission; ia tidak menyiapkan akun administrator. Jangan menjalankan migration atau seeder secara berulang dengan asumsi akan membuat data demo atau akun admin.

### 10.6 Storage dan cache

Jika aplikasi memerlukan penyimpanan file publik, siapkan persistent storage dan jalankan:

```bash
php artisan storage:link
```

Setelah environment production siap, cache konfigurasi dan route sesuai kebutuhan:

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Pastikan direktori `storage` dan `bootstrap/cache` dapat ditulis oleh proses aplikasi. Untuk file upload yang harus bertahan setelah redeploy, gunakan volume/storage persisten atau object storage yang sesuai.

## 11. Pemeriksaan setelah instalasi

Periksa status migration:

```bash
php artisan migrate:status
```

Jalankan test aplikasi:

```bash
php artisan test
```

Periksa log jika halaman gagal dibuka:

```bash
# Windows PowerShell
Get-Content .\storage\logs\laravel.log -Tail 100
```

Untuk production, lihat log service aplikasi dan PostgreSQL pada dashboard hosting. Jangan menampilkan detail exception atau kredensial kepada pengguna akhir.

## 12. Troubleshooting umum

**Database connection refused**
- Pastikan PostgreSQL sedang berjalan.
- Pastikan host dan port benar.
- Pastikan database dan user sudah dibuat.
- Periksa firewall dan konfigurasi SSL.

**could not find driver / PDO PostgreSQL**
- Aktifkan ekstensi PHP `pdo_pgsql` dan `pgsql`.
- Restart PHP/web server setelah mengubah konfigurasi PHP.

**APP_KEY missing**
- Lokal: jalankan `php artisan key:generate`.
- Production: atur `APP_KEY` sebagai environment variable yang aman dan persisten.

**Migration gagal**
- Pastikan database menggunakan PostgreSQL.
- Periksa error migration dan urutan migration.
- Periksa hak akses user database.
- Jangan menghapus data production untuk mengatasi error migration.

**Halaman 500**
- Periksa `storage/logs/laravel.log`.
- Pastikan environment variable production benar.
- Pastikan migration sudah dijalankan.
- Pastikan storage dan cache dapat ditulis.
- Periksa log hosting untuk error startup/build.

**CSS atau JavaScript tidak tampil**
- Jalankan `npm install` dan `npm run build`.
- Pastikan folder `public/build` ikut dihasilkan saat deployment.
- Pastikan web server menyajikan direktori `public`.

## 13. Keamanan dan backup

- Jangan commit `.env`, password database, token, atau `APP_KEY`.
- Pada production, gunakan `APP_DEBUG=false`.
- Gunakan HTTPS.
- Batasi akses database ke layanan yang memerlukan.
- Gunakan akun dengan hak akses minimum.
- Lakukan backup PostgreSQL secara berkala dan uji pemulihannya.
- Jangan menjalankan `migrate:fresh` pada database production.
- Simpan file upload pada storage persisten.
- Siapkan prosedur provisioning administrator yang aman.

## 14. Referensi

- Repository: https://github.com/UseMoc13/crm-medical-device
- Laravel 12 documentation: https://laravel.com/docs/12.x
- Laravel deployment: https://laravel.com/docs/12.x/deployment
- PostgreSQL documentation: https://www.postgresql.org/docs/
- Railway documentation: https://docs.railway.com/

---

**Catatan:** Panduan ini menjelaskan setup berdasarkan konfigurasi source code yang tersedia. Proses deployment Railway tetap memerlukan konfigurasi build/start dan pengujian pada service aktual; repository saat diperiksa belum menyertakan konfigurasi deployment Railway khusus.
