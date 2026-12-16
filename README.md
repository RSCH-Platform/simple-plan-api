# SIMPLE-PLAN API

Backend REST API berbasis Laravel untuk **SIMPLE-PLAN**, sistem internal RS Citra Husada yang mengelola operasional Helpdesk, Inventaris, Maintenance, Graphic Design Request, Notification, Reporting, Backup/Restore, serta Master Data pengguna dan unit kerja.

Panduan pengembangan dan *source of truth* untuk developer maupun coding agent tersedia di [`AGENTS.md`](AGENTS.md).

---

## 1. Ringkasan & Modul Utama

Seluruh endpoint utama tersedia di bawah prefix `/api/v1/*` (didefinisikan di `routes/api.php`) dengan autentikasi Laravel Sanctum dan otorisasi berbasis role/permission.

| Modul | Prefix / Endpoint Utama | Ringkasan Fitur |
| --- | --- | --- |
| **Auth & SSO IAM** | `/api/v1/auth/*`, `/api/v1/auth/sso/*` | Login, register, reset & verifikasi email, logout, profil sesi (`/auth/me`), serta integrasi SSO IAM (`config`, `login`, `callback`, `exchange`). |
| **Dashboard** | `/api/v1/dashboard`, `/api/v1/dashboard/live-stats` | Ringkasan metrik dan statistik live operasional. |
| **Profile & Impersonation** | `/api/v1/profile/*`, `/api/v1/impersonation/*` | Kelola profil & password pengguna, serta fitur impersonate akun untuk admin berizin. |
| **Notifications** | `/api/v1/notifications/*` | Daftar notifikasi, tandai terbaca per item, dan tandai semua terbaca. |
| **Helpdesk Tickets** | `/api/v1/tickets/*` | Pembuatan tiket, klasifikasi, penolakan, penugasan (*assign*), penanganan (*handlings*), eskalasi/de-eskalasi, dan verifikasi penyelesaian. |
| **Inventory & Master Data** | `/api/v1/assets/*`, `/api/v1/inventories/*`, `/api/v1/asset-{classifications,locations,items}/*` | CRUD aset, preview nomor aset, pencarian & lookup UID, master klasifikasi/lokasi/item, QR Code (`/assets/{asset}/qr`), label aset (`/assets/{asset}/label`), dan export label PDF (`/asset-label-exports`). |
| **Maintenance & Logs** | `/api/v1/asset-maintenances/*`, `/api/v1/maintenances/*` | Manajemen jadwal pemeliharaan aset dan pencatatan log eksekusi (`/{maintenance}/logs`). |
| **Graphic Design Request** | `/api/v1/design-requests/*`, `/api/v1/design-reports` | Permintaan desain grafis, penugasan, penolakan, upload draft, revisi, persetujuan, unduh file final, riwayat workflow, dan laporan desain. |
| **Reporting & Export** | `/api/v1/reports/{helpdesk,design-graphic,inventory,maintenance}` | Laporan operasional dan export dokumen (`/export`) untuk Helpdesk, Desain Grafis, Inventaris, dan Maintenance. |
| **Backup & Restore** | `/api/v1/backups/*`, `/api/v1/backup-settings`, `/api/v1/restores/*` | Backup manual/terjadwal, pengaturan jadwal backup otomatis, unduh arsip backup, dan proses restore. |
| **Users, Roles & Units** | `/api/v1/users/*`, `/api/v1/roles/*`, `/api/v1/units/*` | Manajemen user & status aktif, role & permission, serta unit kerja beserta sinkronisasi anggotanya. |

---

## 2. Tech Stack & Prasyarat

### Tech Stack

Berdasarkan `composer.json` dan `package.json`:

- **Runtime & Framework:** PHP `^8.4`, Laravel Framework `^13.17` (REST API + JSON)
- **Database:**
  - **MySQL** untuk lingkungan lokal dan produksi (wajib untuk fitur Backup & Restore)
  - **SQLite (`:memory:`)** untuk *automated testing* (dikonfigurasi di `phpunit.xml` dan CI)
- **Auth & Authorization:** `laravel/sanctum` (`^4.0`), `spatie/laravel-permission` (`^8.3`)
- **API Query & Dokumentasi:** `spatie/laravel-query-builder` (`^7.3`), `darkaonline/l5-swagger` (`^11.1`) / OpenAPI
- **Storage & Backup:** `league/flysystem-aws-s3-v3` (`^3.25.1`) untuk S3/MinIO, `spatie/laravel-backup` (`^10.3`)
- **Dokumen, QR & Export:** `endroid/qr-code`, `phpoffice/phpspreadsheet`, `spatie/browsershot` + Node.js/Puppeteer (`puppeteer` `^25.14.0`)
- **Testing & Code Quality:** `pestphp/pest` (`^5.1`), `pestphp/pest-plugin-laravel` (`^5.0`), `laravel/pint` (`^1.27`)

### Prasyarat Lokal

- **PHP** `>= 8.4` & **Composer** v2
- **MySQL** (disarankan MySQL 8.x)
- **Node.js** `22` & **npm** (diperlukan oleh Puppeteer / Browsershot untuk fitur export PDF/label dan test terkait)
- **MinIO / S3-compatible storage** (opsional di lokal jika menguji disk `s3` atau fitur Backup/Restore ke object storage)

---

## 3. Local Setup & Konfigurasi Environment

### Langkah Instalasi Lokal

1. **Install dependency PHP:**

   ```bash
   composer install
   ```

2. **Install dependency Node.js & Chrome headless shell (untuk Browsershot / export PDF & label):**

   ```bash
   npm ci --ignore-scripts
   npx puppeteer browsers install chrome-headless-shell
   ```

3. **Siapkan file `.env` dan application key:**

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Konfigurasi database MySQL di `.env`:**

   > **Catatan:** Secara default `.env.example` menggunakan `DB_CONNECTION=sqlite`. Untuk pengembangan lokal (terutama agar selaras dengan produksi dan mendukung fitur Backup/Restore), ubah konfigurasi database di `.env` menjadi **MySQL**:

   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=simple_plan
   DB_USERNAME=root
   DB_PASSWORD=
   ```

5. **Jalankan migrasi dan seeder database:**

   ```bash
   php artisan migrate --seed
   ```

6. **Jalankan server API lokal (dan queue worker bila diperlukan):**

   ```bash
   php artisan serve
   ```

   Untuk memproses job antrean seperti **Backup** dan **Restore** (`QUEUE_CONNECTION=database`), jalankan worker di terminal terpisah:

   ```bash
   php artisan queue:work
   ```

   API lokal tersedia di `http://localhost:8000`.

### Konfigurasi Environment Penting (`.env`)

Berikut ringkasan variabel penting pada `.env.example`:

| Kategori | Variabel | Keterangan |
| --- | --- | --- |
| **Database** | `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Default `.env.example` memakai `sqlite`; ubah ke `mysql` untuk lokal/produksi. |
| **Frontend** | `FRONTEND_URL` | URL aplikasi frontend (default `http://localhost:5173`) untuk CORS dan redirect SSO. |
| **SSO / IAM** | `IAM_ENABLED`, `IAM_APP_KEY`, `IAM_BASE_URL`, `IAM_JWT_SECRET`, `IAM_JWT_ALGORITHM`, `IAM_IDENTIFIER_FIELD`, `IAM_SYNC_ROLES`, `IAM_SYNC_UNIT_KERJA` | Konfigurasi integrasi Single Sign-On RSCH. Default `IAM_ENABLED=false`. |
| **Storage (S3/MinIO)** | `FILESYSTEM_DISK`, `FILESYSTEM_TEMPORARY_URL_EXPIRATION_MINUTES`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_ENDPOINT`, `AWS_URL`, `AWS_TEMPORARY_URL`, `AWS_USE_PATH_STYLE_ENDPOINT` | Default `FILESYSTEM_DISK=local`. Ubah ke `s3` dan lengkapi kredensial `AWS_*` (set `AWS_USE_PATH_STYLE_ENDPOINT=true` untuk MinIO). |
| **Backup & Restore** | `BACKUP_AWS_BUCKET`, `BACKUP_TEMPORARY_DIRECTORY`, `BACKUP_ARCHIVE_PASSWORD`, `BACKUP_JOB_TIMEOUT`, `RESTORE_JOB_TIMEOUT`, `RESTORE_QUIESCE_TIMEOUT`, `BACKUP_QUEUE_RETRY_AFTER` | Gunakan `BACKUP_AWS_BUCKET` privat yang terpisah dari `AWS_BUCKET` untuk arsip backup. |
| **Queue** | `QUEUE_CONNECTION=database` | Menjalankan job asinkron (termasuk backup & restore) melalui tabel `jobs`. Wajib menjalankan `php artisan queue:work`. |

---

## 4. Database Migration, Seeder & Akun Default Lokal

Untuk membuat ulang schema dan mengisi seluruh data awal di lingkungan lokal:

```bash
php artisan migrate:fresh --seed
```

### Isi `DatabaseSeeder`

`DatabaseSeeder` menjalankan rangkaian seeder berikut secara berurutan:

1. **RBAC:** `CorePermissionSeeder`, `DomainPermissionSeeder`, `RoleSeeder`
2. **Unit & Kategori Helpdesk:** `UnitSeeder`, `QualityCategorySeeder`, `ItTagSeeder`, `SarprasCategorySeeder`
3. **Pengguna:** `UserSeeder`, `UserExcelSeeder`
4. **Master & Aset Inventaris:** `InventoryMasterSeeder`, `InventoryAssetSeeder`

### 7 Klasifikasi Resmi Inventaris RSCH (`InventoryMasterSeeder`)

`InventoryMasterSeeder` menyediakan 7 klasifikasi resmi aset (ID 1–7) beserta 20 lokasi ruangan/unit dan master item awal:

1. `Tanah`
2. `Bangunan`
3. `Alat Sarpras`
4. `Alat Medis`
5. `Alat Elektronik`
6. `Alat IT`
7. `Kendaraan`

### Akun Default Lokal (`UserSeeder`)

| Field | Nilai |
| --- | --- |
| **Email** | `rsch@gmail.com` |
| **NIP** | `0000.00000` |
| **Password** | `rsch123` |
| **Role** | `super-admin` |
| **Unit** | `IT` |

> **Peringatan:** Kredensial di atas **hanya untuk lingkungan development/lokal**. Jangan gunakan password default pada lingkungan staging maupun produksi.

---

## 5. Dokumentasi API (Swagger UI & OpenAPI)

Dokumentasi API interaktif disediakan melalui **L5-Swagger** dan mengacu pada spesifikasi OpenAPI di [`openapi.yaml`](openapi.yaml).

- **URL Swagger UI Lokal:** `http://localhost:8000/api/documentation`
- **Auto-generate:** Secara default `.env.example` mengaktifkan `L5_SWAGGER_GENERATE_ALWAYS=true` dan `L5_SWAGGER_ROUTE=api/documentation`.
- **Regenerasi Manual:** Jalankan perintah berikut jika mengubah anotasi OpenAPI atau menonaktifkan auto-generate:

  ```bash
  php artisan l5-swagger:generate
  ```

---

## 6. Artisan Commands & Scheduler

### Custom Artisan Commands

| Command | Fungsi | Contoh Penggunaan |
| --- | --- | --- |
| `inventory:import {file} [--dry-run]` | Bulk import data aset inventaris dari file CSV bersih 13 kolom dengan pre-validasi menyeluruh dan opsi simulasi `--dry-run` (tanpa menulis ke database). | `php artisan inventory:import storage/app/assets.csv --dry-run` |
| `maintenance:check-status` | Memeriksa jadwal pemeliharaan aset yang terlambat (*overdue*), memperbarui status `Selesai` > 24 jam ke `Terjadwal`, dan mengirim notifikasi pengingat. | `php artisan maintenance:check-status` |

Contoh menjalankan import nyata (tanpa `--dry-run`):

```bash
php artisan inventory:import storage/app/assets.csv
```

### Scheduled Tasks (`routes/console.php`)

| Nama / Command | Jadwal | Timezone | Fungsi |
| --- | --- | --- | --- |
| `backup:automatic` | Setiap menit (`everyMinute`) | `Asia/Jakarta` | Mengecek pengaturan jadwal backup otomatis dan memasukkan job backup yang jatuh tempo ke antrean (`BackupSettingService::enqueueDue()`). |
| `maintenance:check-status` | Harian (`daily`) | `Asia/Jakarta` | Memeriksa status overdue dan mengirim pengingat jadwal maintenance. |

Untuk menjalankan scheduler di lingkungan lokal:

```bash
php artisan schedule:work
```

---

## 7. Testing, Code Style (Pint) & CI

Automated testing menggunakan **Pest** dengan konfigurasi database **SQLite in-memory** (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`) sesuai `phpunit.xml` dan pipeline GitHub Actions (`.github/workflows/ci.yml`).

### Perintah Lokal (Selaras dengan CI)

- **Cek code style (Pint):**

  ```bash
  ./vendor/bin/pint --test
  ```

- **Auto-fix code style (Pint):**

  ```bash
  ./vendor/bin/pint
  ```

- **Jalankan seluruh automated tests:**

  ```bash
  composer test
  ```

  *(Skrip `composer test` otomatis menjalankan `php artisan config:clear` sebelum `php artisan test`.)*

- **Jalankan test spesifik:**

  ```bash
  php artisan test --filter=InventoryImportCommandTest
  ```

### Pipeline CI (`.github/workflows/ci.yml`)

Setiap Pull Request ke branch `develop` dan `main` menjalankan pipeline CI pada PHP `8.4` + Node.js `22` (dengan Chrome headless shell untuk Browsershot) yang memverifikasi:

1. `./vendor/bin/pint --test`
2. `composer test`

Panduan lengkap penulisan test tersedia di [`docs/TESTING.md`](docs/TESTING.md).

---

## 8. Dokumentasi Teknis & Kontribusi

- [`AGENTS.md`](AGENTS.md) — entry point, *source of truth*, dan aturan pengembangan untuk developer/coding agent.
- [`CONTRIBUTING.md`](CONTRIBUTING.md) — panduan kontribusi, konvensi branch, dan alur Pull Request.
- [`docs/BACKEND-ARCHITECTURE.md`](docs/BACKEND-ARCHITECTURE.md) — arsitektur backend dan konvensi layer (`Route -> FormRequest -> Controller -> Service -> Repository -> Model`).
- [`docs/DATABASE.md`](docs/DATABASE.md) — aturan MySQL, desain schema, relasi, index, transaksi, dan metadata file.
- [`docs/API-GUIDELINES.md`](docs/API-GUIDELINES.md) — guideline desain REST API, format response, dan error handling.
- [`docs/TESTING.md`](docs/TESTING.md) — strategi dan standar automated testing.
- [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) — panduan deployment untuk lingkungan internal RS / produksi.
- [`openapi.yaml`](openapi.yaml) — kontrak API formal OpenAPI.
