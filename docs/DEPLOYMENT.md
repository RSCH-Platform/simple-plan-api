# SIMPLE-PLAN Deployment Guidelines

Panduan ini hanya membahas deployment production SIMPLE-PLAN: environment,
server requirements, `.env`, MySQL, MinIO production, migration, network,
scheduler/queue jika digunakan, logging, backup, rollback, verification, dan
CI/CD sederhana.

Requirement dan batasan infrastruktur mengacu pada `docs/SRS.md`.
Arsitektur backend mengacu pada `docs/BACKEND-ARCHITECTURE.md`.
Aturan database mengacu pada `docs/DATABASE.md`.

Production berjalan pada infrastruktur internal RS, bukan public cloud. Akses
utama melalui jaringan internal.

---

## 1. Deployment Target

Komponen production utama:

```text
Client/Browser -> HTTPS -> Web Server -> Laravel Application
                                      -> MySQL
                                      -> MinIO (jika digunakan)
```

MinIO digunakan sebagai object storage production jika sudah tersedia dan
disetujui. Fitur Backup/Restore memerlukan disk S3-compatible untuk file
aplikasi dan bucket backup terpisah.

---

## 2. Environment Separation

Minimal gunakan environment terpisah:

- development;
- production.

Staging dapat ditambahkan jika dibutuhkan.

Setiap environment memiliki `.env` sendiri dan tidak disimpan di repository.
Jangan menggunakan credential production pada development.

---

## 3. Production Requirements

Server production menyediakan sesuai kebutuhan project:

- PHP version sesuai `composer.json`;
- Composer;
- required PHP extensions;
- web server seperti Nginx atau Apache;
- MySQL;
- MinIO dan bucket backup terpisah untuk fitur Backup/Restore;
- HTTPS/SSL;
- scheduler/cron jika fitur menggunakan Laravel Scheduler;
- queue worker jika fitur menggunakan Queue.

Versi final mengikuti dependency dan server RS yang disepakati.

---

## 4. Environment Configuration

Gunakan `.env` untuk konfigurasi environment-specific.

Contoh production:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://simple-plan.internal

DB_CONNECTION=mysql
DB_HOST=
DB_PORT=3306
DB_DATABASE=simple_plan
DB_USERNAME=
DB_PASSWORD=

FILESYSTEM_DISK=s3
FILESYSTEM_TEMPORARY_URL_EXPIRATION_MINUTES=5
AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=simple-plan
AWS_ENDPOINT=
AWS_TEMPORARY_URL=
AWS_USE_PATH_STYLE_ENDPOINT=true
```

Nilai sebenarnya mengikuti server RS. Jangan menyimpan secret, password, access
key, atau credential production di repository.

---

## 5. Storage Production

Development boleh menggunakan `FILESYSTEM_DISK=local`.

Production dapat menggunakan MinIO melalui S3-compatible Laravel Filesystem:

```env
FILESYSTEM_DISK=s3
```

URL file pada response detail/show ticket, riwayat maintenance, dan avatar dibuat
saat runtime sebagai temporary URL. Atur masa berlakunya dalam menit melalui
`FILESYSTEM_TEMPORARY_URL_EXPIRATION_MINUTES`.
Disk local dan S3/MinIO harus mendukung temporary URL; bucket production tetap
private dan tidak memerlukan penyimpanan URL permanen di database.
`AWS_ENDPOINT` harus dapat dijangkau oleh browser frontend. Jika base URL untuk
akses frontend berbeda dari endpoint koneksi aplikasi, konfigurasi opsional
`AWS_TEMPORARY_URL` dapat digunakan.

Jika ada file lama di local storage, migrasikan file ke MinIO sebelum atau saat
cutover production.

Detail metadata file berada di `docs/DATABASE.md`; cara implementasi akses file
berada di `docs/BACKEND-ARCHITECTURE.md`.

---

## 6. Standard Deployment Flow

Baseline deployment:

```text
backup -> release code -> install dependencies -> configure environment
-> migrate -> optimize Laravel -> restart services -> health check -> smoke test
```

Contoh command:

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Jalankan hanya command yang sesuai dengan konfigurasi project.

---

## 7. File Permissions

Pastikan web server memiliki write access yang tepat untuk:

```text
storage/
bootstrap/cache/
```

Hindari permission terlalu terbuka seperti `777` jika tidak diperlukan.

---

## 8. Database Migration in Production

Jalankan migration production dengan:

```bash
php artisan migrate --force
```

Sebelum migration:

- pastikan backup tersedia jika perubahan berisiko;
- review migration yang akan dijalankan;
- pastikan perubahan kompatibel dengan data existing.

Jangan melakukan perubahan schema manual tanpa alasan dan dokumentasi yang
jelas.

---

## 9. MinIO Setup

Jika MinIO digunakan:

- buat bucket yang dibutuhkan;
- gunakan credential khusus aplikasi;
- gunakan bucket/private object access;
- simpan credential hanya di environment server;
- pastikan Laravel dapat mengakses endpoint MinIO;
- uji upload, download, dan delete.

MySQL tetap menyimpan `object_key`/metadata, bukan endpoint atau temporary
URL.

---

## 10. Scheduler and Queue

Jika project menggunakan Laravel Scheduler, konfigurasi cron sesuai server:

```cron
* * * * * cd /path/to/simple-plan && php artisan schedule:run >> /dev/null 2>&1
```

Jika project menggunakan Queue, jalankan worker dengan process manager yang
sesuai server.

Backup otomatis memakai scheduler setiap menit; jalankan cron di atas secara
permanen pada host deployment. Pada Docker/Sail, jalankan proses terpisah dengan
`php artisan schedule:work` di container aplikasi. Hanya satu scheduler diperlukan
per deployment.

Jika Sail sudah dikonfigurasi, jalankan kedua proses ini pada terminal atau
container terpisah:

```bash
./vendor/bin/sail artisan schedule:work
./vendor/bin/sail artisan queue:work backup --queue=backups --timeout=14400 --tries=1
```

Di production, kelola scheduler dan worker dengan process manager agar keduanya
otomatis hidup kembali setelah container restart. Gunakan salah satu mekanisme
scheduler, `schedule:work` atau cron `schedule:run` setiap menit.

---

## 11. HTTPS and Network

Production harus menggunakan HTTPS.

Akses sistem dibatasi sesuai kebijakan jaringan internal RS.

Pastikan:

- certificate valid;
- port dibuka hanya sesuai kebutuhan;
- MySQL dan MinIO tidak diekspos ke jaringan publik;
- akses administratif dibatasi.

---

## 12. Logging

Production harus menggunakan:

```env
APP_DEBUG=false
```

Gunakan Laravel logging untuk error dan kejadian teknis relevan. Pastikan log
dapat dipantau dan tidak menyimpan secret atau credential.

---

## 13. Backup

Siapkan bucket MinIO private kedua untuk arsip backup, terpisah dari bucket
file aplikasi (`AWS_BUCKET`):

```env
BACKUP_AWS_BUCKET=simple-plan-backups
# Opsional: default storage/app/backup-temp pada host aplikasi.
# BACKUP_TEMPORARY_DIRECTORY=/path/to/private/backup-temp
# Opsional: simpan password di environment jika arsip perlu dienkripsi.
# BACKUP_ARCHIVE_PASSWORD=
# BACKUP_JOB_TIMEOUT=3600
# RESTORE_JOB_TIMEOUT=14400
# RESTORE_QUIESCE_TIMEOUT=120
# BACKUP_QUEUE_RETRY_AFTER=14700
```

Disk `backup` memakai `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`,
`AWS_DEFAULT_REGION`, `AWS_ENDPOINT`, dan `AWS_USE_PATH_STYLE_ENDPOINT` yang
sudah ada. Berikan credential tersebut akses ke kedua bucket. Tetap gunakan
`FILESYSTEM_DISK=s3` untuk upload aplikasi; disk `backup` terpisah dan menulis
objek dengan visibility private. Bucket backup harus dibuat dengan kebijakan
akses private sebelum proses dijalankan. Direktori temporary harus
private, dapat ditulis oleh PHP, dan cukup besar untuk dump database, file
aplikasi sementara, serta ZIP. Direktori ini bukan tujuan akhir arsip.
Job menolak konfigurasi dengan disk default selain `s3` agar upload aplikasi
yang tersimpan pada disk default tidak diam-diam terlewat.

Spatie membuat satu ZIP berformat 2 dengan dua SQL dump dari MySQL yang sama:
`mysql_application` mencakup tabel aplikasi selain tabel operasional/runtime,
sedangkan `mysql_operational` mencakup `backup_histories`, `backup_settings`,
`restore_histories`, `migrations`, dan `failed_jobs`. Data queue, cache, session,
dan token tidak dicadangkan; struktur tabelnya dibuat ulang melalui migration.
ZIP juga memuat objek MinIO di `minio/`, file lokal di `storage/app/public/`,
dan `backup-metadata.json` berisi path dump, daftar migration, dan jumlah file.
Kedua dump, metadata, path, dan jumlah file diverifikasi sebelum penyimpanan.
Arsip lama tetap dapat diakses melalui API backup, tetapi tidak didukung untuk
restore API.
Restore memerlukan `mysql` client pada host aplikasi untuk mengimpor SQL dump
aplikasi. Client memakai koneksi MySQL yang sama dengan aplikasi. User MySQL
memerlukan izin `LOCK TABLES` untuk melindungi tabel operasional saat import.

Jangan jalankan migration selama backup, restore, atau rollback berlangsung.
Di production, hentikan scheduler dan worker terkait secara aman sebelum
migration. Jangan gunakan `migrate:fresh` di production.

Dump MySQL memakai `--single-transaction`, tetapi dua dump dan MinIO tidak
berbagi snapshot atomik. Hentikan sementara operasi tulis bila arsip harus
mewakili satu titik waktu yang sama.

Jalankan worker queue khusus backup, misalnya:

```bash
php artisan queue:work backup --queue=backups --timeout=14400 --tries=1
```

`BACKUP_QUEUE_RETRY_AFTER` harus lebih besar daripada `RESTORE_JOB_TIMEOUT`
ditambah 120 detik. Nilai defaultnya 14700 dan 14400 detik; backup biasa tetap
memiliki timeout 3600 detik. Jangan jalankan worker dengan `--force` saat
restore. Pada Sail, jalankan worker sebagai proses/container terpisah dari web
server. Scheduler
membaca `backup_settings` setiap menit dalam zona Asia/Jakarta; perubahan melalui
`PUT /api/v1/backup-settings` berlaku pada menit berikutnya tanpa deploy ulang.
Frekuensi mingguan menggunakan hari 1=Senin sampai 7=Minggu; tanggal bulanan
dibatasi 1–28. Backup otomatis memakai antrean dan histori yang sama dengan backup
manual. Gunakan `CACHE_STORE=database`, `SESSION_DRIVER=database`, dan queue
database agar lock serta jeda antrean berlaku untuk semua worker.
RunRestore mengaktifkan maintenance mode, menghentikan antrean sementara, dan
menunggu job aktif selesai sebelum backup safety. Sebelum menjalankannya,
hentikan scheduler dan tunggu tugas terjadwal yang sedang berjalan selesai;
hentikan juga penerimaan request tulis dan
tunggu request HTTP yang sudah berjalan selesai; maintenance mode tidak
membatalkan request tersebut. Jika rollback gagal atau worker terhenti, biarkan
maintenance mode dan antrean tetap berhenti sampai pemulihan diperiksa manual.

Sebelum deployment berisiko, backup data relevan:

- MySQL;
- MinIO/object storage jika digunakan;
- konfigurasi penting;
- application release metadata jika dibutuhkan.

Backup mengikuti kebijakan RS. Restore procedure harus pernah diverifikasi,
bukan hanya backup creation.

---

## 14. Rollback

Jika deployment gagal:

1. hentikan perubahan lanjutan;
2. identifikasi masalah;
3. rollback application release jika diperlukan;
4. rollback migration hanya jika aman;
5. restore backup jika diperlukan;
6. lakukan verification ulang.

Jangan menjalankan rollback database otomatis jika migration destructive atau
berisiko kehilangan data.

---

## 15. Post-Deployment Verification

Smoke test minimal:

- login;
- authentication/authorization;
- endpoint utama;
- koneksi MySQL;
- upload/download file jika MinIO digunakan;
- scheduler/queue jika digunakan;
- error log;
- health endpoint jika tersedia.

Pastikan tidak ada error kritis sebelum deployment dianggap selesai.

---

## 16. CI/CD

CI/CD dapat diterapkan bertahap.

Minimal CI:

```text
install dependencies -> code style/static check jika digunakan -> automated tests
```

Deployment otomatis hanya diterapkan jika environment server dan workflow tim
sudah siap. Jangan memaksakan pipeline kompleks pada tahap awal project.
